(function () {
    const ACCEPT = ['image/png', 'image/jpeg', 'image/webp', 'image/jpg'];
    const MAX_BYTES = 2 * 1024 * 1024;
    const OUT_SIZE = 512;

    function isImageFile(file) {
        if (!file) {
            return false;
        }
        return ACCEPT.includes(file.type) || /\.(png|jpe?g|webp)$/i.test(file.name || '');
    }

    function qs(root, sel) {
        return root.querySelector(sel);
    }

    window.wcodexCompanyLogoField = function wcodexCompanyLogoField(root) {
        if (!root) {
            return;
        }
        const filePicker = qs(root, '[data-logo-picker]');
        const logoInput = qs(root, '[data-logo-input]');
        const removeInput = qs(root, '[data-logo-remove]');
        const dropzone = qs(root, '[data-logo-dropzone]');
        const emptyState = qs(root, '[data-logo-empty]');
        const previewWrap = qs(root, '[data-logo-preview]');
        const previewImg = qs(root, '[data-logo-preview-img]');
        const errorEl = qs(root, '[data-logo-error]');
        const editor = qs(root, '[data-logo-editor]');
        const canvas = qs(root, '[data-logo-canvas]');
        const hadServerLogo = Boolean(previewImg && previewImg.getAttribute('src'));

        let img = null;
        let angle = 0;
        let panX = 0;
        let panY = 0;
        let pointer = { down: false, lastX: 0, lastY: 0 };
        let editorOpen = false;
        let dragging = false;

        function setError(message) {
            if (!errorEl) {
                return;
            }
            errorEl.textContent = message || '';
            errorEl.hidden = !message;
        }

        function showPreview(url) {
            if (previewImg) {
                previewImg.src = url;
            }
            if (previewWrap) {
                previewWrap.hidden = !url;
            }
            if (emptyState) {
                emptyState.hidden = Boolean(url);
            }
        }

        function pick() {
            filePicker.click();
        }

        function bounds() {
            const rotated = angle % 180 === 0;
            return {
                bw: rotated ? img.width : img.height,
                bh: rotated ? img.height : img.width,
            };
        }

        function draw() {
            if (!canvas || !img) {
                return;
            }
            const stage = canvas.parentElement;
            const css = stage?.clientWidth || 280;
            const size = Math.round(css * 2);
            canvas.width = size;
            canvas.height = size;
            const ctx = canvas.getContext('2d');
            const { bw, bh } = bounds();
            const scale = Math.max(size / bw, size / bh);
            ctx.fillStyle = '#f6f3ee';
            ctx.fillRect(0, 0, size, size);
            ctx.save();
            ctx.translate(size / 2 + panX, size / 2 + panY);
            ctx.rotate((angle * Math.PI) / 180);
            ctx.drawImage(img, -img.width * scale / 2, -img.height * scale / 2, img.width * scale, img.height * scale);
            ctx.restore();
        }

        function closeEditor() {
            editorOpen = false;
            img = null;
            if (editor) {
                editor.hidden = true;
            }
        }

        function openEditor(file) {
            setError('');
            if (!file) {
                return;
            }
            if (!isImageFile(file)) {
                setError('Usa PNG, JPG o WebP.');
                return;
            }
            if (file.size > MAX_BYTES * 4) {
                setError('El archivo es demasiado grande. Máximo 2 MB al guardar.');
                return;
            }
            const next = new Image();
            next.onload = function () {
                img = next;
                angle = 0;
                panX = 0;
                panY = 0;
                editorOpen = true;
                if (editor) {
                    editor.hidden = false;
                }
                requestAnimationFrame(draw);
            };
            next.onerror = function () {
                setError('No se pudo leer la imagen.');
            };
            next.src = URL.createObjectURL(file);
        }

        function exportBlob() {
            return new Promise(function (resolve) {
                const out = document.createElement('canvas');
                out.width = OUT_SIZE;
                out.height = OUT_SIZE;
                const ctx = out.getContext('2d');
                const ratio = OUT_SIZE / canvas.width;
                const { bw, bh } = bounds();
                const scale = Math.max(canvas.width / bw, canvas.height / bh) * ratio;
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, OUT_SIZE, OUT_SIZE);
                ctx.save();
                ctx.translate(OUT_SIZE / 2 + panX * ratio, OUT_SIZE / 2 + panY * ratio);
                ctx.rotate((angle * Math.PI) / 180);
                ctx.drawImage(img, -img.width * scale / 2, -img.height * scale / 2, img.width * scale, img.height * scale);
                ctx.restore();
                out.toBlob(function (blob) {
                    resolve(blob);
                }, 'image/png');
            });
        }

        async function accept() {
            if (!img) {
                return;
            }
            const blob = await exportBlob();
            if (!blob) {
                setError('No se pudo recortar el logo.');
                return;
            }
            if (blob.size > MAX_BYTES) {
                setError('El recorte supera 2 MB. Usa una imagen más simple.');
                return;
            }
            const file = new File([blob], 'logo.png', { type: 'image/png' });
            const dt = new DataTransfer();
            dt.items.add(file);
            logoInput.files = dt.files;
            showPreview(URL.createObjectURL(blob));
            removeInput.value = '0';
            closeEditor();
        }

        function clearLogo() {
            showPreview('');
            removeInput.value = hadServerLogo ? '1' : '0';
            logoInput.files = new DataTransfer().files;
            setError('');
        }

        function filesFromClipboard(clipboardData) {
            const item = [...(clipboardData?.items || [])].find(function (entry) {
                return entry.type.startsWith('image/');
            });
            return item ? item.getAsFile() : null;
        }

        let awaitingPaste = false;
        const pasteCatcher = document.createElement('div');
        pasteCatcher.setAttribute('contenteditable', 'true');
        pasteCatcher.setAttribute('aria-hidden', 'true');
        pasteCatcher.style.cssText = 'position:fixed;left:-9999px;top:0;width:1px;height:1px;opacity:0;';
        root.appendChild(pasteCatcher);

        async function pasteFromClipboardApi() {
            setError('');
            if (navigator.clipboard && navigator.clipboard.read) {
                try {
                    const items = await navigator.clipboard.read();
                    for (const item of items) {
                        const type = item.types.find(function (entry) {
                            return entry.startsWith('image/');
                        });
                        if (!type) {
                            continue;
                        }
                        const blob = await item.getType(type);
                        openEditor(new File([blob], 'logo-portapapeles.png', { type: type }));
                        return;
                    }
                    setError('El portapapeles no tiene una imagen.');
                    return;
                } catch (err) {
                    // Sigue con el capturador de pegado en contextos sin permiso.
                }
            }
            awaitingPaste = true;
            pasteCatcher.focus();
            try {
                document.execCommand('paste');
            } catch (err) {}
            window.setTimeout(function () {
                if (awaitingPaste && !editorOpen) {
                    setError('Pega la imagen del portapapeles.');
                }
            }, 250);
        }

        dropzone.addEventListener('click', function (event) {
            if (event.target.closest('[data-logo-change], [data-logo-clear]')) {
                return;
            }
            pick();
        });
        dropzone.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                pick();
            }
        });
        dropzone.addEventListener('dragover', function (event) {
            event.preventDefault();
            dragging = true;
            dropzone.classList.add('is-drag');
        });
        dropzone.addEventListener('dragleave', function () {
            dragging = false;
            dropzone.classList.remove('is-drag');
        });
        dropzone.addEventListener('drop', function (event) {
            event.preventDefault();
            dragging = false;
            dropzone.classList.remove('is-drag');
            openEditor(event.dataTransfer?.files?.[0]);
        });
        filePicker.addEventListener('change', function (event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            openEditor(file);
        });
        qs(root, '[data-logo-change]')?.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            pick();
        });
        qs(root, '[data-logo-clear]')?.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            clearLogo();
        });
        qs(root, '[data-logo-rotate]')?.addEventListener('click', function () {
            angle = (angle + 90) % 360;
            draw();
        });
        qs(root, '[data-logo-cancel]')?.addEventListener('click', closeEditor);
        qs(root, '[data-logo-accept]')?.addEventListener('click', accept);
        editor?.addEventListener('click', function (event) {
            if (event.target === editor) {
                closeEditor();
            }
        });
        canvas?.addEventListener('pointerdown', function (event) {
            if (!img) {
                return;
            }
            pointer = { down: true, lastX: event.clientX, lastY: event.clientY };
            canvas.setPointerCapture(event.pointerId);
            event.preventDefault();
        });
        canvas?.addEventListener('pointermove', function (event) {
            if (!pointer.down || !img) {
                return;
            }
            panX += (event.clientX - pointer.lastX) * 2;
            panY += (event.clientY - pointer.lastY) * 2;
            pointer.lastX = event.clientX;
            pointer.lastY = event.clientY;
            draw();
            event.preventDefault();
        });
        canvas?.addEventListener('pointerup', function () {
            pointer.down = false;
        });
        window.addEventListener('paste', function (event) {
            if (editorOpen) {
                return;
            }
            const tag = (event.target?.tagName || '').toLowerCase();
            const fromCatcher = event.target === pasteCatcher;
            if (!awaitingPaste && !fromCatcher && (tag === 'textarea' || tag === 'input')) {
                return;
            }
            const file = filesFromClipboard(event.clipboardData);
            if (!file) {
                return;
            }
            event.preventDefault();
            awaitingPaste = false;
            setError('');
            openEditor(file);
        });
        window.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && editorOpen) {
                closeEditor();
                return;
            }
            if (!(event.ctrlKey || event.metaKey) || event.key.toLowerCase() !== 'b') {
                return;
            }
            const tag = (event.target?.tagName || '').toLowerCase();
            if (tag === 'textarea' || (tag === 'input' && event.target.type !== 'hidden')) {
                return;
            }
            event.preventDefault();
            pasteFromClipboardApi();
        });

        showPreview(previewImg && previewImg.getAttribute('src') ? previewImg.getAttribute('src') : '');
        if (editor) {
            editor.hidden = true;
        }
        void dragging;
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.wcodexCompanyLogoField(document.querySelector('[data-company-logo]'));
    });
})();
