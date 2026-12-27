(function () {
    const createDialog = document.querySelector('[data-staff-dialog="crear"]');
    const editDialog = document.querySelector('[data-staff-dialog="editar"]');
    const editBody = document.querySelector('[data-staff-edit-body]');
    const historyPanel = document.querySelector('[data-staff-history-panel]');
    const historyTitle = document.querySelector('[data-staff-history-title]');
    const historyBody = document.querySelector('[data-staff-history-body]');
    const archiveModal = document.querySelector('[data-staff-archive-modal]');
    const archiveForm = document.querySelector('[data-staff-archive-form]');
    const archiveAction = document.querySelector('[data-staff-archive-action]');
    const archiveId = document.querySelector('[data-staff-archive-id]');
    const archiveTitle = document.querySelector('[data-staff-archive-title]');
    const archiveLead = document.querySelector('[data-staff-archive-lead]');
    const archiveNote = document.querySelector('[data-staff-archive-note]');
    const archiveConfirm = document.querySelector('[data-staff-archive-confirm]');

    function closeManageMenus() {
        document.querySelectorAll('.staff-actions__list').forEach(function (list) {
            list.hidden = true;
        });
    }

    function syncActionsLayout() {
        const table = document.querySelector('.staff-users-table');
        if (!table) {
            return;
        }
        const wasCompact = table.classList.contains('is-compact');
        table.classList.remove('is-compact');
        const visibleRight = document.documentElement.clientWidth;
        const tableRight = table.getBoundingClientRect().right;
        const actionCells = table.querySelectorAll('td.staff-actions');
        let actionsClipped = false;
        actionCells.forEach(function (cell) {
            if (cell.getBoundingClientRect().right > visibleRight - 8) {
                actionsClipped = true;
            }
        });
        if (tableRight > visibleRight + 1 || actionsClipped) {
            table.classList.add('is-compact');
        }
        if (wasCompact !== table.classList.contains('is-compact')) {
            closeManageMenus();
        }
    }

    function closeAll() {
        closeManageMenus();
        if (createDialog) {
            createDialog.hidden = true;
        }
        if (editDialog) {
            editDialog.hidden = true;
        }
        if (editBody) {
            editBody.innerHTML = '';
        }
        if (historyPanel) {
            historyPanel.hidden = true;
        }
        if (archiveModal) {
            archiveModal.hidden = true;
        }
        if (archiveNote) {
            archiveNote.value = '';
        }
        syncArchiveConfirm();
    }

    function syncArchiveConfirm() {
        if (!archiveConfirm || !archiveNote) {
            return;
        }
        archiveConfirm.disabled = archiveNote.value.trim() === '';
    }

    document.querySelectorAll('[data-staff-open="crear"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeAll();
            if (createDialog) {
                createDialog.hidden = false;
            }
        });
    });

    document.querySelectorAll('[data-staff-open="editar"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-staff-id');
            const tpl = document.querySelector('[data-staff-edit="' + id + '"]');
            if (!editDialog || !editBody || !tpl) {
                return;
            }
            closeAll();
            editBody.innerHTML = tpl.innerHTML;
            editDialog.hidden = false;
        });
    });

    document.querySelectorAll('[data-staff-history]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-staff-history');
            closeAll();
            if (!historyPanel || !historyBody) {
                return;
            }
            historyTitle.textContent = 'Historial';
            historyBody.innerHTML = '<p>Cargando…</p>';
            historyPanel.hidden = false;
            fetch('/index.php?p=usuarios&historial=' + encodeURIComponent(id), { credentials: 'same-origin' })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    historyTitle.textContent = 'Historial · ' + (data.name || '');
                    if (!data.ok || !data.items || data.items.length === 0) {
                        historyBody.innerHTML = '<p>Sin movimientos.</p>';
                        return;
                    }
                    historyBody.innerHTML = data.items.map(function (item) {
                        return '<article class="staff-history__item"><p><b>' + escapeHtml(item.accion) + '</b> · '
                            + escapeHtml(item.created_at || '') + '</p><p>' + escapeHtml(item.detalle || '')
                            + '</p><p>' + escapeHtml(item.actor_name || 'Sistema') + '</p></article>';
                    }).join('');
                })
                .catch(function () {
                    historyBody.innerHTML = '<p>No se pudo cargar el historial.</p>';
                });
        });
    });

    const statusTitles = {
        archivar: 'Archivar usuario',
        desarchivar: 'Desarchivar usuario',
        desactivar: 'Desactivar usuario',
        activar: 'Activar usuario'
    };

    document.addEventListener('click', function (event) {
        const btn = event.target.closest('[data-staff-archive]');
        if (!btn) {
            return;
        }
        const action = btn.getAttribute('data-staff-archive');
        const id = btn.getAttribute('data-staff-id');
        const name = btn.getAttribute('data-staff-name') || '';
        closeAll();
        if (!archiveModal || !archiveAction || !archiveId) {
            return;
        }
        archiveAction.value = action;
        archiveId.value = id;
        archiveTitle.textContent = statusTitles[action] || 'Cambiar estado';
        archiveLead.textContent = name;
        archiveModal.hidden = false;
        archiveNote.focus();
        syncArchiveConfirm();
    });

    if (archiveNote) {
        archiveNote.addEventListener('input', syncArchiveConfirm);
    }
    if (archiveForm) {
        archiveForm.addEventListener('submit', function (event) {
            if (!archiveNote || archiveNote.value.trim() === '') {
                event.preventDefault();
                syncArchiveConfirm();
            }
        });
    }

    document.querySelectorAll('[data-staff-manage]').forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            event.stopPropagation();
            const menu = btn.parentElement;
            const list = menu ? menu.querySelector('.staff-actions__list') : null;
            const willOpen = list ? list.hidden : false;
            closeManageMenus();
            if (list && willOpen) {
                list.hidden = false;
            }
        });
    });

    document.addEventListener('click', function (event) {
        if (event.target.closest('[data-staff-close]')) {
            closeAll();
            return;
        }
        if (!event.target.closest('.staff-actions__menu')) {
            closeManageMenus();
        }
    });

    syncActionsLayout();
    window.requestAnimationFrame(syncActionsLayout);
    window.addEventListener('load', syncActionsLayout);
    window.setTimeout(syncActionsLayout, 50);
    window.addEventListener('resize', syncActionsLayout);
    if (window.ResizeObserver) {
        const layoutObserver = new ResizeObserver(syncActionsLayout);
        layoutObserver.observe(document.body);
        const stage = document.querySelector('.panel-stage') || document.querySelector('main');
        if (stage) {
            layoutObserver.observe(stage);
        }
    }
    new MutationObserver(function () {
        window.requestAnimationFrame(syncActionsLayout);
        window.setTimeout(syncActionsLayout, 80);
        window.setTimeout(syncActionsLayout, 250);
    }).observe(document.body, { attributes: true, attributeFilter: ['class'] });
    const sideToggle = document.querySelector('.wcodex-side-toggle');
    if (sideToggle) {
        sideToggle.addEventListener('click', function () {
            window.requestAnimationFrame(syncActionsLayout);
            window.setTimeout(syncActionsLayout, 80);
            window.setTimeout(syncActionsLayout, 250);
            window.setTimeout(syncActionsLayout, 450);
        });
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
})();
