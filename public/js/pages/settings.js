/**
 * Halaman Pengaturan (/settings)
 * Mengelola pemantauan status WhatsApp Bot serta pemindaian & penggabungan duplikat Master Temuan AI.
 */
(function () {
    'use strict';

    var config = window.MARS_SETTINGS_CONFIG || {};
    var waOverviewTimer = null;
    var waOverviewUrl = config.waOverviewUrl || '';
    var waOverviewBusy = false;
    var duplicateGroupsCache = [];

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function waOverviewBadge(st) {
        var state = (st && st.state) || '';
        if (st && (st.ready || state === 'standby')) return '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-green-700"><span class="w-2 h-2 rounded-full bg-green-500"></span>Terhubung</span>';
        if (state === 'qr') return '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-amber-700"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Menunggu QR</span>';
        if (state === 'never_linked') return '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-500"><span class="w-2 h-2 rounded-full bg-gray-400"></span>Belum ditautkan</span>';
        if (state === 'starting' || state === 'authenticated') return '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-amber-700"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Menyambungkan</span>';
        if (state === 'offline') return '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-red-600"><span class="w-2 h-2 rounded-full bg-red-500"></span>Bot offline</span>';
        return '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-red-600"><span class="w-2 h-2 rounded-full bg-red-500"></span>Terputus</span>';
    }

    function loadWaOverview(manual) {
        if (waOverviewBusy || !waOverviewUrl) return;
        waOverviewBusy = true;
        var btn = document.getElementById('waOverviewRefresh');
        var note = document.getElementById('waOverviewNote');
        var oldLabel = btn ? btn.textContent : '';
        if (btn && manual) { btn.disabled = true; btn.textContent = 'Memeriksa...'; }
        clearTimeout(waOverviewTimer);
        fetch(waOverviewUrl, { headers: { 'Accept': 'application/json' } })
            .then(function (response) {
                var ct = response.headers.get('content-type') || '';
                if (!ct.includes('application/json')) {
                    throw new Error(response.redirected || response.status === 401 || response.status === 419
                        ? 'Sesi login berakhir. Muat ulang halaman dan login kembali.'
                        : 'Server mengembalikan respons tidak valid (HTTP ' + response.status + ').');
                }
                return response.json();
            })
            .then(function (data) {
                var statuses = (data && data.statuses) || {};
                var empty = Object.keys(statuses).length === 0;
                if (note) {
                    if (!data.configured) {
                        note.textContent = data.message || 'Bot WhatsApp belum dikonfigurasi.';
                        note.classList.remove('hidden');
                    } else if (empty && data.message) {
                        note.textContent = data.message;
                        note.classList.remove('hidden');
                    } else {
                        note.classList.add('hidden');
                    }
                }
                Object.keys(statuses).forEach(function (id) {
                    var row = document.getElementById('wa-row-' + id);
                    if (!row) return;
                    var st = statuses[id] || statuses[String(id)];
                    var statusCell = row.querySelector('[data-wa-cell="status"]');
                    var numberCell = row.querySelector('[data-wa-cell="number"]');
                    if (statusCell) statusCell.innerHTML = waOverviewBadge(st);
                    if (numberCell) numberCell.textContent = (st && st.account) ? '+' + st.account : '-';
                });
                var pending = Object.keys(statuses).some(function (id) {
                    var s = (statuses[id] || {}).state;
                    return ['qr', 'starting', 'authenticated'].indexOf(s) !== -1;
                });
                waOverviewTimer = setTimeout(function () { loadWaOverview(false); }, pending ? 5000 : 15000);
            })
            .catch(function (error) {
                if (note) {
                    note.textContent = (error && error.message) || 'Service bot WhatsApp tidak dapat dihubungi.';
                    note.classList.remove('hidden');
                }
                waOverviewTimer = setTimeout(function () { loadWaOverview(false); }, 10000);
            })
            .finally(function () {
                waOverviewBusy = false;
                if (btn && manual) { btn.disabled = false; btn.textContent = oldLabel || 'Cek Ulang'; }
            });
    }

    function openDuplicateModal() {
        var modal = document.getElementById('duplicateStandardsModal');
        if (!modal) return;
        modal.classList.remove('hidden');

        var loading = document.getElementById('duplicateScanLoading');
        var empty = document.getElementById('duplicateScanEmpty');
        var errBox = document.getElementById('duplicateScanError');
        var body = document.getElementById('duplicateScanBody');
        var list = document.getElementById('duplicateGroupsList');

        if (loading) loading.classList.remove('hidden');
        if (empty) empty.classList.add('hidden');
        if (errBox) errBox.classList.add('hidden');
        if (body) body.classList.add('hidden');
        if (list) list.innerHTML = '';

        fetch(config.duplicateScanUrl, { headers: { 'Accept': 'application/json' } })
            .then(function (r) {
                if (!r.ok) throw new Error('Gagal memindai duplikat (HTTP ' + r.status + ').');
                return r.json();
            })
            .then(function (data) {
                if (loading) loading.classList.add('hidden');
                duplicateGroupsCache = (data && data.groups) || [];
                if (duplicateGroupsCache.length === 0) {
                    if (empty) empty.classList.remove('hidden');
                    return;
                }

                var summary = document.getElementById('duplicateSummaryText');
                if (summary) {
                    summary.textContent = 'Ditemukan ' + data.total_duplicates + ' baris mirip dalam ' + data.total_groups + ' kelompok. Centang kelompok yang ingin digabung.';
                }

                var selectAll = document.getElementById('duplicateSelectAll');
                if (selectAll) selectAll.checked = true;

                renderDuplicateGroups(duplicateGroupsCache);
                if (body) body.classList.remove('hidden');
            })
            .catch(function (err) {
                if (loading) loading.classList.add('hidden');
                if (errBox) {
                    errBox.textContent = (err && err.message) || 'Terjadi kesalahan saat memindai duplikat.';
                    errBox.classList.remove('hidden');
                }
            });
    }

    function closeDuplicateModal() {
        var modal = document.getElementById('duplicateStandardsModal');
        if (modal) modal.classList.add('hidden');
    }

    function renderDuplicateGroups(groups) {
        var list = document.getElementById('duplicateGroupsList');
        if (!list) return;
        list.innerHTML = groups.map(function (group, idx) {
            var dupesHtml = group.duplicates.map(function (d) {
                return '<div class="mt-2 pl-3 border-l-2 border-amber-300 text-xs">'
                    + '<div class="flex flex-wrap items-center gap-1.5">'
                    + '<span class="px-1.5 py-0.5 rounded bg-red-50 text-red-700 font-medium">Akan digabung</span>'
                    + '<span class="text-gray-400">' + escapeHtml(d.reason) + ' (' + d.similarity + '%) · dipakai ' + d.usage_count + 'x</span>'
                    + '</div>'
                    + '<p class="text-gray-800 mt-1">' + escapeHtml(d.finding) + '</p>'
                    + '<p class="text-gray-500">(' + escapeHtml(d.answer) + ')</p>'
                    + '</div>';
            }).join('');

            return '<div class="rounded-lg border border-gray-200 p-3.5 bg-white">'
                + '<label class="flex items-start gap-2.5 cursor-pointer">'
                + '<input type="checkbox" class="duplicate-group-checkbox mt-1 rounded border-gray-300 text-blue-600 focus:ring-blue-500" data-group-index="' + idx + '" checked>'
                + '<div class="min-w-0 flex-1">'
                + '<div class="flex flex-wrap items-center gap-1.5 text-xs">'
                + '<span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">Standar Utama</span>'
                + '<span class="text-gray-400">dipakai ' + group.keeper.usage_count + 'x</span>'
                + '</div>'
                + '<p class="text-sm font-medium text-gray-900 mt-1">' + escapeHtml(group.keeper.finding) + '</p>'
                + '<p class="text-xs text-gray-600">(' + escapeHtml(group.keeper.answer) + ')</p>'
                + dupesHtml
                + '</div>'
                + '</label>'
                + '</div>';
        }).join('');
    }

    function toggleAllDuplicateGroups(checked) {
        document.querySelectorAll('.duplicate-group-checkbox').forEach(function (cb) {
            cb.checked = !!checked;
        });
    }

    function confirmMergeDuplicates() {
        var merges = [];
        document.querySelectorAll('.duplicate-group-checkbox:checked').forEach(function (cb) {
            var idx = parseInt(cb.getAttribute('data-group-index'), 10);
            var group = duplicateGroupsCache[idx];
            if (!group) return;
            merges.push({
                keeper_id: group.keeper.id,
                remove_ids: group.duplicates.map(function (d) { return d.id; }),
            });
        });

        if (merges.length === 0) {
            if (typeof window.showAlert === 'function') {
                window.showAlert('Pilih minimal 1 kelompok untuk digabungkan.', 'warning');
            }
            return;
        }

        var btn = document.getElementById('btnConfirmMergeDuplicates');
        var oldText = btn ? btn.textContent : '';
        if (btn) { btn.disabled = true; btn.textContent = 'Menggabungkan...'; }

        var csrf = document.querySelector('meta[name="csrf-token"]');
        fetch(config.duplicateMergeUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf ? csrf.getAttribute('content') : '',
            },
            body: JSON.stringify({ merges: merges }),
        })
            .then(function (r) {
                if (!r.ok) throw new Error('Gagal menggabungkan duplikat (HTTP ' + r.status + ').');
                return r.json();
            })
            .then(function (data) {
                var countEl = document.getElementById('findingStandardCountText');
                if (countEl && typeof data.remaining_count === 'number') {
                    countEl.textContent = data.remaining_count.toLocaleString('id-ID');
                }
                closeDuplicateModal();
                if (typeof window.showAlert === 'function') {
                    window.showAlert(data.message || 'Duplikat berhasil digabungkan.', 'success');
                }
            })
            .catch(function (err) {
                var errBox = document.getElementById('duplicateScanError');
                if (errBox) {
                    errBox.textContent = (err && err.message) || 'Gagal menggabungkan duplikat.';
                    errBox.classList.remove('hidden');
                }
            })
            .finally(function () {
                if (btn) { btn.disabled = false; btn.textContent = oldText || 'Gabungkan Terpilih'; }
            });
    }

    function onAiAutoLearnModeChange(selectEl) {
        var btn = document.getElementById('btnSaveAutoLearnMode');
        if (!btn || !selectEl) return;
        var initial = selectEl.getAttribute('data-initial-mode') || '';
        var changed = selectEl.value !== initial;
        btn.classList.toggle('hidden', !changed);
    }

    window.loadWaOverview = loadWaOverview;
    window.onAiAutoLearnModeChange = onAiAutoLearnModeChange;
    window.openDuplicateModal = openDuplicateModal;
    window.closeDuplicateModal = closeDuplicateModal;
    window.toggleAllDuplicateGroups = toggleAllDuplicateGroups;
    window.confirmMergeDuplicates = confirmMergeDuplicates;

    document.addEventListener('DOMContentLoaded', function () {
        loadWaOverview(false);
    });
})();
