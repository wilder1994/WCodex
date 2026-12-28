(function () {
    const cfg = window.wcodexPlatformMaps || {};
    const mapEl = document.getElementById('platform-map');
    const fallbackEl = document.getElementById('platform-map-fallback');
    if (!mapEl) {
        return;
    }

    let mapInstance = null;
    let markers = [];
    let currentLayer = 'empresa';

    function showFallback() {
        if (fallbackEl) {
            fallbackEl.classList.remove('hidden');
        }
    }

    function hideFallback() {
        if (fallbackEl) {
            fallbackEl.classList.add('hidden');
        }
    }

    function clearMarkers() {
        markers.forEach(function (marker) {
            marker.setMap(null);
        });
        markers = [];
    }

    function pinTitle(pin, layer) {
        if (layer === 'clientes') {
            return pin.name || pin.title || 'Cliente';
        }
        return pin.trade_name || pin.legal_name || pin.title || 'Empresa';
    }

    function pinPosition(pin) {
        const lat = parseFloat(pin.latitude ?? pin.lat);
        const lng = parseFloat(pin.longitude ?? pin.lng);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
            return null;
        }
        return { lat: lat, lng: lng };
    }

    function renderLayer(layer) {
        if (!mapInstance || !window.google || !google.maps) {
            return;
        }
        currentLayer = layer === 'clientes' ? 'clientes' : 'empresa';
        clearMarkers();
        const pins = Array.isArray(cfg[currentLayer]) ? cfg[currentLayer] : [];
        const color = currentLayer === 'empresa' ? '#8a6232' : '#0284c7';
        pins.forEach(function (pin) {
            const position = pinPosition(pin);
            if (!position) {
                return;
            }
            const marker = new google.maps.Marker({
                position: position,
                map: mapInstance,
                title: pinTitle(pin, currentLayer),
                icon: {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: 7,
                    fillColor: color,
                    fillOpacity: 1,
                    strokeColor: '#1c1915',
                    strokeWeight: 1.5,
                },
            });
            markers.push(marker);
        });
    }

    window.platformMapSetLayer = renderLayer;

    function initMap() {
        if (!window.google || !google.maps) {
            showFallback();
            return;
        }
        hideFallback();
        mapEl.innerHTML = '';
        mapInstance = new google.maps.Map(mapEl, {
            center: cfg.center || { lat: 4.5709, lng: -74.2973 },
            zoom: Number(cfg.zoom) > 0 ? Number(cfg.zoom) : 6,
            mapTypeControl: false,
            streetViewControl: false,
            fullscreenControl: false,
            clickableIcons: false,
        });
        renderLayer(currentLayer);
        mapEl.dataset.wcodexGoogleMap = '1';
    }

    function loadGoogleMaps(apiKey) {
        if (window.google && google.maps) {
            return Promise.resolve();
        }
        return new Promise(function (resolve, reject) {
            const cb = '__wcodexPlatformMapReady';
            window[cb] = function () {
                resolve();
                delete window[cb];
            };
            const script = document.createElement('script');
            script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(apiKey)
                + '&callback=' + cb;
            script.async = true;
            script.defer = true;
            script.onerror = function () {
                reject(new Error('No se pudo cargar Google Maps'));
            };
            document.head.appendChild(script);
        });
    }

    if (!cfg.apiKey) {
        showFallback();
        return;
    }

    loadGoogleMaps(cfg.apiKey).then(initMap).catch(showFallback);
})();
