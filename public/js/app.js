function toggleSearch(inputId, btn) {
    var input = document.getElementById(inputId);
    if (!input) return;
    if (input.classList.contains('w-0')) {
        input.classList.remove('w-0', 'px-0', 'border-0', 'opacity-0', 'pointer-events-none');
        input.classList.add('mars-search-open', 'w-48', 'sm:w-64', 'px-3', 'border', 'border-gray-300', 'rounded-lg', 'opacity-100', 'pointer-events-auto');
        input.focus();
    } else {
        input.classList.add('w-0', 'px-0', 'border-0', 'opacity-0', 'pointer-events-none');
        input.classList.remove('mars-search-open', 'w-48', 'sm:w-64', 'px-3', 'border', 'border-gray-300', 'rounded-lg', 'opacity-100', 'pointer-events-auto');
        input.value = '';
        input.dispatchEvent(new Event('input'));
        var wrap = input.closest('.relative');
        if (wrap) {
            var list = wrap.querySelector('ul');
            if (list) list.classList.add('hidden');
        }
    }
}

function positionSuggest(btn, listId) {
    var list = document.getElementById(listId);
    if (!list) return;
    var ref = null;
    if (btn && btn.tagName === 'INPUT') ref = btn;
    else if (btn && btn.parentElement) {
        var inp = btn.parentElement.querySelector('input');
        if (inp) ref = inp;
    }
    if (!ref) ref = btn;
    if (!ref) return;
    var rect = ref.getBoundingClientRect();
    list.style.position = 'fixed';
    list.style.top = (rect.bottom + 4) + 'px';
    list.style.left = Math.max(8, Math.min(rect.left, window.innerWidth - rect.width - 8)) + 'px';
    list.style.right = 'auto';
    list.classList.add('z-30');
}

document.addEventListener('click', function(e) {
    document.querySelectorAll('[data-mars-search], [id^="searchGerai"], [id="searchLaporan"], [id="searchRanking"], [id="searchKomplain"], [id="searchUser"], [id="searchPg"], [id="searchPeriode"], [id="searchHargaLab"], [id="searchHargaAirBaku"], [id="searchTemuan"], [id="searchFranchisee"], [id="searchPendampingan"], [id="searchReminder"], [id="searchJadwal"], [id="labResultSearch"]').forEach(function(input) {
        var container = input.closest('.relative');
        if (container) {
            var list = container.querySelector('ul');
            var inside = container.contains(e.target);
            if (!inside) {
                if (list) list.classList.add('hidden');
            }
            if (!inside && !input.classList.contains('w-0') && input.value === '') {
                input.classList.add('w-0', 'px-0', 'border-0', 'opacity-0', 'pointer-events-none');
                input.classList.remove('mars-search-open', 'w-48', 'sm:w-64', 'px-3', 'border', 'border-gray-300', 'rounded-lg', 'opacity-100', 'pointer-events-auto');
            }
        }
    });
});

function toggleSidebar() {
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebarOverlay');
    var btn = document.getElementById('burgerBtn');
    var isOpen = sidebar.classList.contains('-translate-x-full');
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
    if (btn) btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

    if (!sidebar.classList.contains('-translate-x-full')) {
        document.documentElement.style.overflow = 'hidden';
        var firstLink = sidebar.querySelector('a, button');
        if (firstLink) firstLink.focus({preventScroll:true});
    } else {
        document.documentElement.style.overflow = '';
        if (btn) btn.focus({preventScroll:true});
    }

    var top = document.getElementById('burgerTop');
    var mid = document.getElementById('burgerMid');
    var bot = document.getElementById('burgerBot');
    var navbarMars = document.getElementById('navbarMars');
    var fabMenus = document.querySelectorAll('.fixed.bottom-6.right-6');
    var burgerBtn = document.getElementById('burgerBtn');
    if (sidebar.classList.contains('-translate-x-full')) {
        top.style.transform = 'none';
        mid.style.opacity = '1';
        bot.style.transform = 'none';
        burgerBtn.style.opacity = '1';
        navbarMars.style.opacity = '1';
        navbarMars.style.transform = 'translateX(0)';
        fabMenus.forEach(function(el) { el.style.opacity = '1'; el.classList.remove('pointer-events-none'); });
    } else {
        top.style.transform = 'translateY(11px) rotate(45deg)';
        mid.style.opacity = '0';
        bot.style.transform = 'translateY(-11px) rotate(-45deg)';
        burgerBtn.style.opacity = '0.4';
        navbarMars.style.opacity = '0';
        navbarMars.style.transform = 'translateX(20px)';
        fabMenus.forEach(function(el) { el.style.opacity = '0.4'; el.classList.add('pointer-events-none'); });
    }
}

function toggleBuatLaporan() {
    var dd = document.getElementById('buatLaporanDropdown');
    dd.classList.toggle('hidden');
}

document.addEventListener('click', function(e) {
    var wrapper = document.getElementById('buatLaporanWrapper');
    if (wrapper && !wrapper.contains(e.target)) {
        var dd=document.getElementById('buatLaporanDropdown'); if(dd) dd.classList.add('hidden');
    }
    var notifWrapper = document.getElementById('notifWrapper');
    if (notifWrapper && !notifWrapper.contains(e.target)) {
        var nd=document.getElementById('notifDropdown'); if(nd) nd.classList.add('hidden');
    }
});
document.addEventListener('keydown', function(e){
    if(e.key==='Escape'){
        var openDialogs = Array.prototype.slice.call(
            document.querySelectorAll('[role="dialog"]:not(.hidden), .fixed.inset-0.z-50:not(.hidden)')
        ).filter(function(el) {
            return !el.hasAttribute('data-static-modal') && el.id !== 'franchiseeLoginOverlay';
        });
        if (openDialogs.length > 0) {
            var topModal = openDialogs[openDialogs.length - 1];
            var closeHandlerEl = topModal.querySelector('[data-modal-backdrop], [data-modal-close], .fixed.inset-0[onclick]');
            if (closeHandlerEl) {
                closeHandlerEl.click();
            } else {
                topModal.classList.add('hidden');
                topModal.classList.remove('flex');
            }
            return;
        }
        var sb=document.getElementById('sidebar');
        if(sb && !sb.classList.contains('-translate-x-full')) toggleSidebar();
        var dd=document.getElementById('buatLaporanDropdown'); if(dd) dd.classList.add('hidden');
        var nd=document.getElementById('notifDropdown'); if(nd) nd.classList.add('hidden');
        var ov=document.getElementById('sidebarOverlay'); if(ov && !ov.classList.contains('hidden')) ov.classList.add('hidden');
    }
});

function toggleTugas() {
    document.getElementById('tugasSubmenu').classList.toggle('hidden');
    document.getElementById('tugasArrow').classList.toggle('rotate-180');
}

function toggleMonitoring() {
    document.getElementById('monitoringSubmenu').classList.toggle('hidden');
    document.getElementById('monitoringArrow').classList.toggle('rotate-180');
}

function closeModal() {
    Swal.close();
}

function showAlert(msg) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({ text: msg, icon: 'info', confirmButtonText: 'OK', confirmButtonColor: '#3B82F6', customClass: { popup: 'swal-small', confirmButton: 'swal-small-btn' } });
    } else {
        alert(msg);
    }
}

function showConfirm(msg, onConfirm) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            text: msg,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3B82F6',
            cancelButtonColor: '#9CA3AF',
            confirmButtonText: 'Ya',
            cancelButtonText: 'Tidak',
            customClass: {
                popup: 'swal-small',
                confirmButton: 'swal-small-btn',
                cancelButton: 'swal-small-btn',
            },
            didOpen: function() {
                var content = Swal.getHtmlContainer();
                if (content) content.style.whiteSpace = 'pre-line';
            }
        }).then(function(result) {
            if (result.isConfirmed) onConfirm();
        });
    } else {
        if (confirm(msg)) onConfirm();
    }
}

document.addEventListener('submit', function(e) {
    var form = e.target;
    if (form.method && form.method.toUpperCase() === 'GET') return;

    var confirmMessage = form.dataset.confirm;
    if (confirmMessage && form.dataset.confirmed !== 'true') {
        e.preventDefault();
        showConfirm(confirmMessage, function() {
            form.dataset.confirmed = 'true';
            form.submit();
        });
        return;
    }

    var submitBtn = e.submitter;
    if (submitBtn && submitBtn.type === 'submit') {
        submitBtn.disabled = true;
        setTimeout(function() { submitBtn.disabled = false; }, 3000);
    }
});

window.MARS = Object.assign(window.MARS || {}, {
    csrfToken: function() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : '';
    },
    escapeHtml: function(str) {
        if (str === null || str === undefined) return '';
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(String(str)));
        return div.innerHTML;
    },
    openModal: function(id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.add('flex');
    },
    closeModal: function(id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        el.classList.remove('flex');
    },
    syncModalScrollLock: function() {
        var dialogs = document.querySelectorAll('[role="dialog"], .fixed.inset-0.z-50');
        var hasOpen = false;
        for (var i = 0; i < dialogs.length; i++) {
            var el = dialogs[i];
            if (el.id === 'sidebar') continue;
            if (!el.classList.contains('hidden') && el.style.display !== 'none') {
                hasOpen = true;
                break;
            }
        }
        document.documentElement.classList.toggle('mars-modal-open', hasOpen);
    },
    fetchJson: function(url, options) {
        options = options || {};
        var headers = Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': this.csrfToken()
        }, options.headers || {});
        if (options.body && typeof options.body === 'object' && !(options.body instanceof FormData) && !headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(options.body);
        }
        return fetch(url, Object.assign({}, options, {
            credentials: options.credentials || 'same-origin',
            headers: headers
        })).then(function(response) {
            return response.text().then(function(text) {
                var data = null;
                try { data = text ? JSON.parse(text) : null; } catch (err) { data = null; }
                if (!response.ok) {
                    var msg = (data && (data.error || data.message)) || ('HTTP ' + response.status);
                    var errObj = new Error(msg);
                    errObj.status = response.status;
                    errObj.data = data;
                    throw errObj;
                }
                return data;
            });
        });
    },
    closeAllCardActionMenus: function(exceptCell) {
        document.querySelectorAll('.mars-card-menu-open').forEach(function(cell) {
            if (exceptCell && cell === exceptCell) return;
            cell.classList.remove('mars-card-menu-open');
            var row = cell.closest('tr');
            if (row) row.classList.remove('mars-card-row-open');
            var toggle = cell.querySelector('.mars-card-menu-toggle');
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
        });
    },
    initCardActionMenus: function(root) {
        var scope = root || document;
        var tables = scope.querySelectorAll ? scope.querySelectorAll('table.mars-table-cards') : [];
        tables.forEach(function(table) {
            var tbody = table.querySelector('tbody');
            if (!tbody) return;
            tbody.querySelectorAll('tr').forEach(function(tr) {
                if (tr.dataset.cardMenuInit === '1') return;
                var actionCell = tr.querySelector('td.mars-table-actions, td[data-label="Aksi"]');
                if (!actionCell || actionCell.querySelector('.mars-card-menu-toggle')) return;
                tr.dataset.cardMenuInit = '1';

                var hasInteractive = actionCell.querySelector('button, a, form, label');
                if (!hasInteractive) {
                    actionCell.setAttribute('data-card-empty-action', '1');
                    return;
                }

                var panel = document.createElement('div');
                panel.className = 'mars-card-menu-panel';
                while (actionCell.firstChild) {
                    panel.appendChild(actionCell.firstChild);
                }

                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'mars-card-menu-toggle';
                btn.setAttribute('aria-label', 'Menu aksi');
                btn.setAttribute('aria-expanded', 'false');
                btn.innerHTML = '<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a1.75 1.75 0 110-3.5 1.75 1.75 0 010 3.5zm0 5.75a1.75 1.75 0 110-3.5 1.75 1.75 0 010 3.5zm0 5.75a1.75 1.75 0 110-3.5 1.75 1.75 0 010 3.5z"/></svg>';

                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    var isOpen = actionCell.classList.contains('mars-card-menu-open');
                    window.MARS.closeAllCardActionMenus(actionCell);
                    if (isOpen) {
                        actionCell.classList.remove('mars-card-menu-open');
                        tr.classList.remove('mars-card-row-open');
                        btn.setAttribute('aria-expanded', 'false');
                    } else {
                        actionCell.classList.add('mars-card-menu-open');
                        tr.classList.add('mars-card-row-open');
                        btn.setAttribute('aria-expanded', 'true');
                    }
                });

                panel.addEventListener('click', function(e) {
                    var target = e.target.closest('button, a');
                    if (target) {
                        setTimeout(function() {
                            window.MARS.closeAllCardActionMenus();
                        }, 50);
                    }
                });

                actionCell.appendChild(btn);
                actionCell.appendChild(panel);
                tr.classList.add('mars-card-has-menu');
            });

            if (tbody.dataset.cardMenuObserver !== '1' && typeof MutationObserver !== 'undefined') {
                tbody.dataset.cardMenuObserver = '1';
                var observer = new MutationObserver(function() {
                    window.MARS.initCardActionMenus(table);
                });
                observer.observe(tbody, { childList: true });
            }
        });
    }
});

document.addEventListener('DOMContentLoaded', function() {
    if (window.MARS_MODULE_PERMS && Array.isArray(window.MARS_MODULE_PERMS.disabled)) {
        var disabled = window.MARS_MODULE_PERMS.disabled;
        var main = document.querySelector('main');
        if (main) {
            if (disabled.indexOf('delete') !== -1) {
                main.querySelectorAll('form').forEach(function(form) {
                    var methodInput = form.querySelector('input[name="_method"][value="DELETE"]');
                    var act = (form.getAttribute('action') || '').toLowerCase();
                    if (methodInput || act.indexOf('/delete') !== -1 || act.indexOf('/hapus-periode') !== -1) {
                        form.remove();
                    }
                });
                main.querySelectorAll('button, a').forEach(function(el) {
                    var txt = (el.textContent || '').trim().toLowerCase();
                    var onClick = (el.getAttribute('onclick') || '').toLowerCase();
                    if (txt === 'hapus' || txt.indexOf('hapus ') === 0 || onClick.indexOf('delete') !== -1 || onClick.indexOf('hapus') !== -1) {
                        el.remove();
                    }
                });
            }
            if (disabled.indexOf('create') !== -1) {
                main.querySelectorAll('button, a').forEach(function(el) {
                    var label = (el.getAttribute('aria-label') || '').toLowerCase();
                    var onClick = (el.getAttribute('onclick') || '').toLowerCase();
                    var href = (el.getAttribute('href') || '').toLowerCase();
                    var txt = (el.textContent || '').trim().toLowerCase();
                    if (
                        label.indexOf('tambah') === 0 ||
                        onClick.indexOf('opencreate') !== -1 ||
                        onClick.indexOf('openadd') !== -1 ||
                        href.slice(-7) === '/create' ||
                        txt === 'tambah' ||
                        txt.indexOf('+ tambah') === 0
                    ) {
                        el.remove();
                    }
                });
            }
            if (disabled.indexOf('edit_info') !== -1) {
                main.querySelectorAll('button').forEach(function(el) {
                    var onClick = (el.getAttribute('onclick') || '').toLowerCase();
                    if (onClick.indexOf('openinfoedit') !== -1) {
                        el.remove();
                    }
                });
            }
            if (disabled.indexOf('edit') !== -1) {
                main.querySelectorAll('button, a').forEach(function(el) {
                    var onClick = (el.getAttribute('onclick') || '').toLowerCase();
                    var href = (el.getAttribute('href') || '').toLowerCase();
                    var txt = (el.textContent || '').trim().toLowerCase();
                    if (
                        txt === 'edit' ||
                        onClick.indexOf('openedit') !== -1 ||
                        href.slice(-5) === '/edit' ||
                        href.slice(-11) === '/start-edit'
                    ) {
                        el.remove();
                    }
                });
                main.querySelectorAll('form').forEach(function(form) {
                    var act = (form.getAttribute('action') || '').toLowerCase();
                    if (act.slice(-6) === '/tutup' || act.slice(-5) === '/buka' || act.slice(-14) === '/toggle-active' || act.slice(-11) === '/start-edit') {
                        form.remove();
                    }
                });
            }
            if (disabled.indexOf('import') !== -1) {
                main.querySelectorAll('button, a, form').forEach(function(el) {
                    var onClick = (el.getAttribute('onclick') || '').toLowerCase();
                    var href = (el.getAttribute('href') || '').toLowerCase();
                    var act = (el.getAttribute('action') || '').toLowerCase();
                    var txt = (el.textContent || '').trim().toLowerCase();
                    if (
                        txt === 'import' ||
                        txt.indexOf('import ') === 0 ||
                        txt.indexOf('sync ') === 0 ||
                        onClick.indexOf('import') !== -1 ||
                        href.indexOf('/import') !== -1 ||
                        act.indexOf('/import') !== -1 ||
                        act.slice(-5) === '/sync'
                    ) {
                        el.remove();
                    }
                });
            }
            if (disabled.indexOf('export') !== -1) {
                main.querySelectorAll('button, a').forEach(function(el) {
                    var onClick = (el.getAttribute('onclick') || '').toLowerCase();
                    var href = (el.getAttribute('href') || '').toLowerCase();
                    var txt = (el.textContent || '').trim().toLowerCase();
                    if (
                        txt === 'export' ||
                        txt === 'excel' ||
                        txt === 'pdf' ||
                        txt === 'qr' ||
                        txt.indexOf('export ') === 0 ||
                        txt.indexOf('download qr') !== -1 ||
                        onClick.indexOf('export') !== -1 ||
                        onClick.indexOf('showpdfmodal') !== -1 ||
                        href.indexOf('/export') !== -1 ||
                        href.indexOf('/pdf') !== -1 ||
                        href.indexOf('/excel') !== -1 ||
                        href.indexOf('/qrcode') !== -1 ||
                        href.indexOf('/qr-all') !== -1
                    ) {
                        el.remove();
                    }
                });
            }
            if (disabled.indexOf('whatsapp') !== -1) {
                main.querySelectorAll('button, a, form').forEach(function(el) {
                    var onClick = (el.getAttribute('onclick') || '').toLowerCase();
                    var act = (el.getAttribute('action') || '').toLowerCase();
                    var txt = (el.textContent || '').trim().toLowerCase();
                    if (
                        txt.indexOf('whatsapp') !== -1 ||
                        txt.indexOf('template wa') !== -1 ||
                        txt.indexOf('kirim wa') !== -1 ||
                        onClick.indexOf('whatsapp') !== -1 ||
                        onClick.indexOf('watemplate') !== -1 ||
                        act.indexOf('/whatsapp') !== -1 ||
                        act.indexOf('/mark-sent') !== -1 ||
                        act.indexOf('/retry') !== -1
                    ) {
                        el.remove();
                    }
                });
            }
        }
    }
    window.MARS.initCardActionMenus();
    window.MARS.syncModalScrollLock();
    if (typeof MutationObserver !== 'undefined' && document.body) {
        var modalObserver = new MutationObserver(function() {
            window.MARS.syncModalScrollLock();
        });
        modalObserver.observe(document.body, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['class', 'style']
        });
    }
});

document.addEventListener('click', function(e) {
    if (!e.target.closest('.mars-card-menu-open')) {
        window.MARS.closeAllCardActionMenus();
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        window.MARS.closeAllCardActionMenus();
    }
});
