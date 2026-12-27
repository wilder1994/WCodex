(function () {
    const COMMUNE_CITIES = new Set([
        'armenia', 'barranquilla', 'bucaramanga', 'cali', 'cartagena', 'cartagena de indias',
        'cucuta', 'ibague', 'manizales', 'medellin', 'monteria', 'neiva', 'pasto', 'pereira',
        'popayan', 'santa marta', 'santiago de cali', 'sincelejo', 'valledupar', 'villavicencio',
    ]);

    let mapsLoader = null;
    let caliCache = null;

    function normalizePlace(value) {
        return String(value || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/\p{M}/gu, '')
            .trim();
    }

    function classifyArea(name, city) {
        const n = normalizePlace(name);
        const c = normalizePlace(city);
        if (!n) {
            return 'none';
        }
        if (n.includes('vereda')) {
            return 'vereda';
        }
        if (n.includes('corregimiento')) {
            return 'corregimiento';
        }
        if (n.includes('localidad')) {
            return 'localidad';
        }
        if (n.includes('comuna')) {
            return 'comuna';
        }
        if (c.startsWith('bogota') || c === 'distrito capital') {
            return 'localidad';
        }
        if (COMMUNE_CITIES.has(c)) {
            return 'comuna';
        }
        return 'none';
    }

    function pickArea(components, city) {
        const get = function (type) {
            const row = (components || []).find(function (item) {
                return (item.types || []).includes(type);
            });
            return row ? (row.longText || row.long_name || '') : '';
        };
        const cityNorm = normalizePlace(city);
        const ranked = [
            get('administrative_area_level_3'),
            get('sublocality_level_1'),
            get('sublocality'),
        ].filter(function (name) {
            return name && normalizePlace(name) !== cityNorm;
        });
        for (const name of ranked) {
            const kind = classifyArea(name, city);
            if (kind !== 'none') {
                return { name: name, kind: kind };
            }
        }
        return { name: '', kind: 'none' };
    }

    function componentText(component) {
        if (!component) {
            return '';
        }
        return component.longText || component.long_name || component.shortText || component.short_name || '';
    }

    function parsePlaceComponents(components) {
        const get = function (type) {
            const c = (components || []).find(function (x) {
                return (x.types || []).includes(type);
            });
            return componentText(c);
        };
        const route = get('route');
        const number = get('street_number');
        const address = [route, number].filter(Boolean).join(' ') || '';
        const locality = get('locality') || get('administrative_area_level_2') || '';
        const sublocality = get('sublocality') || get('sublocality_level_1') || '';
        const city = locality || (classifyArea(sublocality, '') === 'none' ? sublocality : '') || '';
        const department = get('administrative_area_level_1') || '';
        const area = pickArea(components, city);
        return { address: address, city: city, department: department, area: area.name, areaKind: area.kind };
    }

    function latLngParts(location) {
        if (!location) {
            return null;
        }
        const lat = typeof location.lat === 'function' ? location.lat() : location.lat;
        const lng = typeof location.lng === 'function' ? location.lng() : location.lng;
        if (lat == null || lng == null) {
            return null;
        }
        return { lat: Number(lat), lng: Number(lng) };
    }

    function placeDisplayName(place) {
        if (!place) {
            return '';
        }
        if (typeof place.displayName === 'string') {
            return place.displayName;
        }
        return place.displayName?.text || '';
    }

    function loadGoogleMaps(apiKey) {
        if (window.google?.maps?.importLibrary) {
            return Promise.resolve();
        }
        if (mapsLoader) {
            return mapsLoader;
        }
        mapsLoader = new Promise(function (resolve, reject) {
            const cb = '__wcodexGeoMapsReady_' + Date.now();
            window[cb] = function () {
                resolve();
                delete window[cb];
            };
            const script = document.createElement('script');
            script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(apiKey)
                + '&v=weekly&loading=async&callback=' + cb;
            script.async = true;
            script.onerror = function () {
                reject(new Error('No se pudo cargar Google Maps'));
            };
            document.head.appendChild(script);
        });
        return mapsLoader;
    }

    function ringContains(lat, lng, ring) {
        if (!Array.isArray(ring) || ring.length < 3) {
            return false;
        }
        let inside = false;
        for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
            const xi = Number(ring[i][0]);
            const yi = Number(ring[i][1]);
            const xj = Number(ring[j][0]);
            const yj = Number(ring[j][1]);
            const hit = ((yi > lat) !== (yj > lat))
                && (lng < ((xj - xi) * (lat - yi)) / ((yj - yi) || 1e-12) + xi);
            if (hit) {
                inside = !inside;
            }
        }
        return inside;
    }

    function polygonContains(lat, lng, rings) {
        if (!Array.isArray(rings) || !ringContains(lat, lng, rings[0] || [])) {
            return false;
        }
        for (let i = 1; i < rings.length; i++) {
            if (ringContains(lat, lng, rings[i])) {
                return false;
            }
        }
        return true;
    }

    function locateCaliComuna(lat, lng, geo) {
        if (!geo?.features || lat == null || lng == null) {
            return null;
        }
        for (const feature of geo.features) {
            const geom = feature.geometry;
            if (!geom) {
                continue;
            }
            const hit = geom.type === 'Polygon'
                ? polygonContains(lat, lng, geom.coordinates)
                : (geom.coordinates || []).some(function (rings) {
                    return polygonContains(lat, lng, rings);
                });
            if (hit) {
                return {
                    code: feature.properties?.code || '',
                    name: feature.properties?.name || '',
                };
            }
        }
        return null;
    }

    function paintCaliLayer(map, geo, selectedCode) {
        if (!map?.data || !geo) {
            return;
        }
        map.data.forEach(function (feature) {
            map.data.remove(feature);
        });
        map.data.addGeoJson(geo);
        map.data.setStyle(function (feature) {
            const selected = feature.getProperty('code') === selectedCode;
            return {
                strokeColor: selected ? '#8a6232' : '#cfc6ba',
                strokeOpacity: 0.9,
                strokeWeight: selected ? 2.2 : 1,
                fillColor: '#c4a46a',
                fillOpacity: selected ? 0.28 : 0.07,
                clickable: false,
            };
        });
    }

    async function fetchCaliComunas() {
        if (caliCache) {
            return caliCache;
        }
        const res = await fetch('/geo/cali-comunas.geojson');
        if (!res.ok) {
            return null;
        }
        caliCache = await res.json();
        return caliCache;
    }

    window.wcodexCompanyGeoAddress = function wcodexCompanyGeoAddress(root, config) {
        if (!root) {
            return;
        }
        const addressInput = root.querySelector('[data-geo-address]');
        const cityInput = root.querySelector('[data-geo-city]');
        const departmentInput = root.querySelector('[data-geo-department]');
        const latInput = root.querySelector('[data-geo-lat]');
        const lngInput = root.querySelector('[data-geo-lng]');
        const coordsEl = root.querySelector('[data-geo-coords]');
        const openBtn = root.querySelector('[data-geo-open]');
        const modal = document.querySelector('[data-geo-modal]');
        const mapEl = modal?.querySelector('[data-geo-map]');
        const searchInput = modal?.querySelector('[data-geo-search]');
        const suggestionsEl = modal?.querySelector('[data-geo-suggestions]');
        const searchingEl = modal?.querySelector('[data-geo-searching]');
        const labelEl = modal?.querySelector('[data-geo-label]');
        const comunaEl = modal?.querySelector('[data-geo-comuna]');
        const outsideEl = modal?.querySelector('[data-geo-outside]');
        const missingKeyEl = modal?.querySelector('[data-geo-missing-key]');
        const confirmBtn = modal?.querySelector('[data-geo-confirm]');

        const maps = config.maps || {};
        let latitude = config.latitude !== null && config.latitude !== '' ? Number(config.latitude) : null;
        let longitude = config.longitude !== null && config.longitude !== '' ? Number(config.longitude) : null;
        let map = null;
        let marker = null;
        let searchTimer = null;
        let sessionToken = null;
        let draftLat = null;
        let draftLng = null;
        let draftAddress = '';
        let draftCity = '';
        let draftDepartment = '';
        let draftLabel = '';
        let draftComuna = null;
        let caliGeo = null;

        function renderCoords() {
            if (!coordsEl) {
                return;
            }
            if (latitude === null || longitude === null || Number.isNaN(latitude) || Number.isNaN(longitude)) {
                coordsEl.hidden = true;
                coordsEl.textContent = '';
                latInput.value = '';
                lngInput.value = '';
                return;
            }
            coordsEl.hidden = false;
            coordsEl.textContent = 'Coordenadas: ' + Number(latitude).toFixed(5) + ', ' + Number(longitude).toFixed(5);
            latInput.value = String(latitude);
            lngInput.value = String(longitude);
        }

        function renderDraft() {
            if (labelEl) {
                labelEl.textContent = draftLabel || 'Sin ubicación seleccionada';
            }
            if (comunaEl) {
                comunaEl.hidden = !draftComuna;
                comunaEl.textContent = draftComuna ? (draftComuna.name + ' · IDESC Cali') : '';
            }
            if (outsideEl) {
                outsideEl.hidden = Boolean(draftComuna) || draftLat === null;
            }
            if (confirmBtn) {
                confirmBtn.disabled = draftLat === null;
            }
        }

        function applyCaliComuna(lat, lng) {
            if (!caliGeo || lat == null || lng == null) {
                return;
            }
            const hit = locateCaliComuna(Number(lat), Number(lng), caliGeo);
            draftComuna = hit;
            if (map) {
                paintCaliLayer(map, caliGeo, hit?.code || '');
            }
            renderDraft();
        }

        function setDraftFromLatLng(lat, lng) {
            draftLat = lat;
            draftLng = lng;
            draftLabel = lat.toFixed(5) + ', ' + lng.toFixed(5);
            applyCaliComuna(lat, lng);
            renderDraft();
            const geocoder = new google.maps.Geocoder();
            geocoder.geocode({ location: { lat: lat, lng: lng } }, function (results, status) {
                if (status !== 'OK' || !results?.[0]) {
                    return;
                }
                const parsed = parsePlaceComponents(results[0].address_components);
                draftAddress = parsed.address || results[0].formatted_address || draftAddress;
                draftCity = parsed.city || draftCity;
                draftDepartment = parsed.department || draftDepartment;
                draftLabel = results[0].formatted_address || draftLabel;
                if (searchInput) {
                    searchInput.value = draftLabel;
                }
                applyCaliComuna(lat, lng);
                renderDraft();
            });
        }

        function initMap() {
            if (!mapEl || !window.google?.maps) {
                return;
            }
            mapEl.innerHTML = '';
            const hasCoords = draftLat !== null && draftLng !== null;
            const center = hasCoords
                ? { lat: Number(draftLat), lng: Number(draftLng) }
                : { lat: Number(maps.center?.lat || 4.5709), lng: Number(maps.center?.lng || -74.2973) };
            map = new google.maps.Map(mapEl, {
                center: center,
                zoom: hasCoords ? 16 : Number(maps.zoom || 6),
                mapTypeId: google.maps.MapTypeId.HYBRID,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: false,
            });
            marker = new google.maps.Marker({
                map: map,
                position: center,
                draggable: true,
            });
            marker.addListener('dragend', function () {
                const pos = marker.getPosition();
                setDraftFromLatLng(pos.lat(), pos.lng());
            });
            map.addListener('click', function (event) {
                marker.setPosition(event.latLng);
                setDraftFromLatLng(event.latLng.lat(), event.latLng.lng());
            });
            if (hasCoords) {
                draftLabel = addressInput.value || (draftLat + ', ' + draftLng);
            }
            fetchCaliComunas().then(function (geo) {
                caliGeo = geo;
                applyCaliComuna(draftLat, draftLng);
            }).catch(function () {});
            renderDraft();
        }

        function closeMap() {
            if (modal) {
                modal.hidden = true;
            }
            if (suggestionsEl) {
                suggestionsEl.hidden = true;
                suggestionsEl.innerHTML = '';
            }
            if (searchTimer) {
                clearTimeout(searchTimer);
                searchTimer = null;
            }
        }

        async function openMap() {
            if (!modal) {
                return;
            }
            modal.hidden = false;
            draftLat = latitude;
            draftLng = longitude;
            draftAddress = addressInput.value || '';
            draftCity = cityInput.value || '';
            draftDepartment = departmentInput.value || '';
            draftComuna = null;
            draftLabel = addressInput.value || '';
            if (searchInput) {
                searchInput.value = '';
            }
            if (suggestionsEl) {
                suggestionsEl.hidden = true;
                suggestionsEl.innerHTML = '';
            }
            if (missingKeyEl) {
                missingKeyEl.hidden = Boolean(maps.apiKey);
                missingKeyEl.textContent = 'Configura GOOGLE_MAPS_API_KEY para buscar y mostrar el mapa.';
            }
            renderDraft();
            if (!maps.apiKey) {
                return;
            }
            try {
                await loadGoogleMaps(maps.apiKey);
                await google.maps.importLibrary('maps');
                await google.maps.importLibrary('places');
                sessionToken = new google.maps.places.AutocompleteSessionToken();
                initMap();
            } catch (err) {
                if (missingKeyEl) {
                    missingKeyEl.hidden = false;
                    missingKeyEl.textContent = 'No se pudo cargar el mapa.';
                }
            }
        }

        async function fetchSuggestions(query) {
            if (!window.google?.maps?.places?.AutocompleteSuggestion) {
                return;
            }
            if (searchingEl) {
                searchingEl.hidden = false;
            }
            try {
                if (!sessionToken) {
                    sessionToken = new google.maps.places.AutocompleteSessionToken();
                }
                const request = {
                    input: query,
                    includedRegionCodes: ['co'],
                    language: 'es',
                    sessionToken: sessionToken,
                };
                const result = await google.maps.places.AutocompleteSuggestion.fetchAutocompleteSuggestions(request);
                const suggestions = (result.suggestions || [])
                    .map(function (row) { return row.placePrediction; })
                    .filter(Boolean)
                    .slice(0, 6)
                    .map(function (prediction) {
                        return {
                            prediction: prediction,
                            label: prediction.text?.text || prediction.mainText?.text || prediction.toString?.() || 'Lugar',
                            secondary: prediction.secondaryText?.text || '',
                        };
                    });
                suggestionsEl.innerHTML = '';
                suggestions.forEach(function (item) {
                    const li = document.createElement('li');
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.innerHTML = '<span>' + item.label + '</span>' + (item.secondary ? '<i>' + item.secondary + '</i>' : '');
                    btn.addEventListener('click', function () {
                        selectSuggestion(item);
                    });
                    li.appendChild(btn);
                    suggestionsEl.appendChild(li);
                });
                suggestionsEl.hidden = suggestions.length === 0;
            } catch (err) {
                suggestionsEl.hidden = true;
                suggestionsEl.innerHTML = '';
            } finally {
                if (searchingEl) {
                    searchingEl.hidden = true;
                }
            }
        }

        async function selectSuggestion(item) {
            if (!item?.prediction) {
                return;
            }
            suggestionsEl.hidden = true;
            try {
                const place = item.prediction.toPlace();
                await place.fetchFields({
                    fields: ['displayName', 'formattedAddress', 'location', 'addressComponents'],
                });
                sessionToken = new google.maps.places.AutocompleteSessionToken();
                const coords = latLngParts(place.location);
                if (!coords) {
                    return;
                }
                map.setCenter(coords);
                map.setZoom(16);
                marker.setPosition(coords);
                const parsed = parsePlaceComponents(place.addressComponents || []);
                const name = placeDisplayName(place);
                draftLat = coords.lat;
                draftLng = coords.lng;
                draftAddress = parsed.address || place.formattedAddress || name || item.label || '';
                draftCity = parsed.city;
                draftDepartment = parsed.department;
                draftLabel = place.formattedAddress || name || draftAddress;
                if (searchInput) {
                    searchInput.value = draftLabel;
                }
                applyCaliComuna(coords.lat, coords.lng);
                renderDraft();
            } catch (err) {}
        }

        function confirmPlace() {
            if (draftLat === null || draftLng === null) {
                return;
            }
            latitude = draftLat;
            longitude = draftLng;
            if (draftAddress) {
                addressInput.value = draftAddress;
            }
            if (draftCity) {
                cityInput.value = draftCity;
            }
            if (draftDepartment) {
                departmentInput.value = draftDepartment;
            }
            renderCoords();
            closeMap();
        }

        openBtn?.addEventListener('click', openMap);
        modal?.querySelectorAll('[data-geo-close]').forEach(function (btn) {
            btn.addEventListener('click', closeMap);
        });
        confirmBtn?.addEventListener('click', confirmPlace);
        searchInput?.addEventListener('input', function () {
            if (searchTimer) {
                clearTimeout(searchTimer);
            }
            const q = (searchInput.value || '').trim();
            if (q.length < 2) {
                suggestionsEl.hidden = true;
                suggestionsEl.innerHTML = '';
                return;
            }
            searchTimer = setTimeout(function () {
                fetchSuggestions(q);
            }, 250);
        });
        window.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && modal && !modal.hidden) {
                closeMap();
            }
        });
        renderCoords();
    };

    document.addEventListener('DOMContentLoaded', function () {
        const root = document.querySelector('[data-company-geo]');
        if (!root) {
            return;
        }
        const raw = root.getAttribute('data-geo-config') || '{}';
        let config = {};
        try {
            config = JSON.parse(raw);
        } catch (err) {
            config = {};
        }
        window.wcodexCompanyGeoAddress(root, config);
    });
})();
