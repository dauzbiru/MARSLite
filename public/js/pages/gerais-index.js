(() => {
    const configEl = document.getElementById('geraisPageConfig');
    const dataEl = document.getElementById('geraisPageData');
    if (!dataEl) return;

    const payload = JSON.parse(dataEl.textContent || '{}');
    const kotaMap = payload.kotaMap || {};
    const geraiData = payload.gerais || [];
    const isReadOnly = configEl?.dataset.readonly === '1';
    const csrfToken = window.MARS.csrfToken();
    const escapeHtml = window.MARS.escapeHtml;

    const fabToggle = document.getElementById('fabToggle');
    const fabActions = document.getElementById('fabActions');
    const fabIcon = document.getElementById('fabIcon');

    window.closeFab = function () {
        if (!fabActions || !fabIcon) return;
        fabActions.classList.remove('opacity-100', 'scale-100', 'pointer-events-auto');
        fabActions.classList.add('opacity-0', 'scale-0', 'pointer-events-none');
        fabIcon.classList.remove('rotate-45');
    };

    window.openFab = function () {
        if (!fabActions || !fabIcon) return;
        fabActions.classList.remove('opacity-0', 'scale-0', 'pointer-events-none');
        fabActions.classList.add('opacity-100', 'scale-100', 'pointer-events-auto');
        fabIcon.classList.add('rotate-45');
    };

    if (fabToggle && fabActions) {
        fabToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            if (fabActions.classList.contains('opacity-100')) {
                window.closeFab();
            } else {
                window.openFab();
            }
        });

        document.addEventListener('click', (e) => {
            if (fabActions.classList.contains('opacity-100') && !e.target.closest('#fabMenu')) {
                window.closeFab();
            }
        });
    }

    window.updateDlLink = function () {
        const status = document.getElementById('dlStatus').value;
        document.getElementById('dlDownloadBtn').href = `/gerais/export?status=${status}`;
    };

    window.openDownloadModal = function () {
        window.closeFab();
        document.getElementById('dlStatus').value = 'all';
        window.updateDlLink();
        document.getElementById('downloadModal').classList.remove('hidden');
    };

    window.closeDownloadModal = function () {
        document.getElementById('downloadModal').classList.add('hidden');
    };

    window.openQrModal = function (id) {
        window.closeFab();
        const g = geraiData.find((x) => x.id === id);
        if (!g) return;
        document.getElementById('qrGeraiLabel').textContent = `${g.kode_gerai} - ${g.nama_gerai}`;
        document.getElementById('qrImg').src = `/gerais/${id}/qrcode`;
        document.getElementById('qrDownloadBtn').href = `/gerais/${id}/qrcode`;
        document.getElementById('qrModal').classList.remove('hidden');
    };

    window.closeQrModal = function () {
        document.getElementById('qrModal').classList.add('hidden');
    };

    window.openKotaModal = function () {
        document.getElementById('kotaModal').classList.remove('hidden');
    };

    window.closeKotaModal = function () {
        document.getElementById('kotaModal').classList.add('hidden');
    };

    function appendHiddenInput(form, name, value) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.appendChild(input);
    }

    window.toggleAddKotaForm = function () {
        const form = document.getElementById('kotaAddForm');
        form.classList.toggle('hidden');
        if (!form.classList.contains('hidden')) {
            document.getElementById('add_kode').value = '';
            document.getElementById('add_nama_kota').value = '';
            document.getElementById('add_area').value = '';
            document.getElementById('add_kode').focus();
        }
    };

    window.submitAddKota = function () {
        const kode = document.getElementById('add_kode').value.trim();
        const namaKota = document.getElementById('add_nama_kota').value.trim();
        const area = document.getElementById('add_area').value.trim();
        if (!kode || !namaKota || !area) return;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/gerais/kota-maps';
        appendHiddenInput(form, '_token', csrfToken);
        appendHiddenInput(form, 'kode', kode);
        appendHiddenInput(form, 'nama_kota', namaKota);
        appendHiddenInput(form, 'area', area);
        document.body.appendChild(form);
        form.submit();
    };

    window.editKotaRow = function (btn) {
        const row = btn.closest('tr');
        row.querySelectorAll('.kota-view').forEach((el) => el.classList.add('hidden'));
        row.querySelectorAll('.kota-edit').forEach((el) => el.classList.remove('hidden'));
    };

    window.cancelEditKotaRow = function (btn) {
        const row = btn.closest('tr');
        row.querySelectorAll('.kota-edit').forEach((el) => el.classList.add('hidden'));
        row.querySelectorAll('.kota-view').forEach((el) => el.classList.remove('hidden'));
    };

    window.saveKotaRow = function (btn, id) {
        const row = btn.closest('tr');
        const inputs = row.querySelectorAll('.kota-edit');
        const namaKota = inputs[0].value.trim();
        const area = inputs[1].value.trim();
        if (!namaKota || !area) return;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/gerais/kota-maps/${id}`;
        appendHiddenInput(form, '_token', csrfToken);
        appendHiddenInput(form, '_method', 'PUT');
        appendHiddenInput(form, 'kode', row.querySelector('td:first-child').textContent.trim());
        appendHiddenInput(form, 'nama_kota', namaKota);
        appendHiddenInput(form, 'area', area);
        document.body.appendChild(form);
        form.submit();
    };

    window.checkKotaFromKode = function () {
        const kode = document.getElementById('create_kode_gerai').value.trim().toUpperCase();
        const fieldsDiv = document.getElementById('createKotaFields');
        if (kode.length >= 3) {
            const prefix = kode.substring(0, 3);
            if (kotaMap[prefix]) {
                fieldsDiv.classList.add('hidden');
                document.getElementById('create_nama_kota').value = '';
                document.getElementById('create_area').value = '';
            } else {
                fieldsDiv.classList.remove('hidden');
            }
        } else {
            fieldsDiv.classList.add('hidden');
        }
    };

    window.openCreateModal = function () {
        window.closeFab();
        document.getElementById('create_kode_gerai').value = '';
        document.getElementById('create_nama_gerai').value = '';
        document.getElementById('create_franchisee').value = '';
        document.getElementById('create_user_franchisee').value = '';
        document.getElementById('create_kategori_gerai').value = '';
        document.getElementById('create_jumlah_karyawan').value = '6';
        document.getElementById('create_alamat').value = '';
        document.getElementById('create_google_maps_url').value = '';
        document.getElementById('create_email').value = '';
        document.getElementById('create_no_telepon').value = '';
        document.getElementById('create_opening_at').value = '';
        document.getElementById('create_nama_kota').value = '';
        document.getElementById('create_area').value = '';
        document.getElementById('createKotaFields').classList.add('hidden');
        document.getElementById('createModal').classList.remove('hidden');
    };

    window.closeCreateModal = function () {
        document.getElementById('createModal').classList.add('hidden');
    };

    window.openEditModal = function (id) {
        window.closeFab();
        const g = geraiData.find((x) => x.id === id);
        if (!g) return;
        document.getElementById('editForm').action = `/gerais/${id}`;
        document.getElementById('edit_kode_gerai').value = g.kode_gerai;
        document.getElementById('edit_nama_gerai').value = g.nama_gerai;
        document.getElementById('edit_franchisee').value = g.franchisee;
        document.getElementById('edit_user_franchisee').value = g.user_franchisee;
        document.getElementById('edit_kategori_gerai').value = g.kategori_gerai;
        document.getElementById('edit_jumlah_karyawan').value = g.jumlah_karyawan;
        document.getElementById('edit_alamat').value = g.alamat;
        document.getElementById('edit_google_maps_url').value = g.google_maps_url;
        document.getElementById('edit_email').value = g.email;
        document.getElementById('edit_no_telepon').value = g.no_telepon;
        document.getElementById('edit_opening_at').value = g.opening_at;
        document.getElementById('edit_nama_kota').value = g.nama_kota;
        document.getElementById('edit_area').value = g.area;
        document.getElementById('editModal').classList.remove('hidden');
    };

    window.closeEditModal = function () {
        document.getElementById('editModal').classList.add('hidden');
    };

    window.openImportModal = function () {
        window.closeFab();
        document.getElementById('importModal').classList.remove('hidden');
    };

    window.closeImportModal = function () {
        document.getElementById('importModal').classList.add('hidden');
    };

    let filterTimer = null;
    let picked = false;
    let currentGeraiStatus = 'aktif';
    let sortState = {};

    const searchInput = document.getElementById('searchGerai');

    function filterGeraiNow(raw) {
        const q = (raw || '').toLowerCase();
        searchInput.value = q;
        renderGeraiTable();
        if (picked) {
            picked = false;
            return;
        }
        const list = document.getElementById('geraiSuggest');
        list.innerHTML = '';
        if (!q) {
            list.classList.add('hidden');
            return;
        }
        const matches = geraiData.filter((g) => (
            g.kode_gerai.toLowerCase().includes(q)
            || g.nama_gerai.toLowerCase().includes(q)
            || (g.franchisee || '').toLowerCase().includes(q)
            || (g.alamat || '').toLowerCase().includes(q)
            || (g.kategori_gerai || '').toLowerCase().includes(q)
        )).slice(0, 8);
        if (matches.length === 0) {
            list.classList.add('hidden');
            return;
        }
        matches.forEach((g) => {
            const li = document.createElement('li');
            li.className = 'px-3 py-2 cursor-pointer hover:bg-blue-50 text-sm';
            const code = document.createElement('span');
            code.className = 'font-medium text-gray-800';
            code.textContent = g.kode_gerai;
            const name = document.createElement('span');
            name.className = 'text-gray-500';
            name.textContent = ` - ${g.nama_gerai}`;
            li.append(code, name);
            li.addEventListener('mousedown', (e) => {
                e.preventDefault();
                searchInput.value = g.nama_gerai;
                list.classList.add('hidden');
                picked = true;
                clearTimeout(filterTimer);
                renderGeraiTable();
            });
            list.appendChild(li);
        });
        const btn = searchInput.parentElement.querySelector('button');
        positionSuggest(btn, 'geraiSuggest');
        list.classList.remove('hidden');
    }

    window.filterGerai = function (q) {
        clearTimeout(filterTimer);
        picked = false;
        filterTimer = setTimeout(() => filterGeraiNow(q), 180);
    };

    window.filterGeraiByStatus = function (status) {
        currentGeraiStatus = status;
        renderGeraiTable();
        [
            { btn: document.getElementById('filterAktif'), active: status === 'aktif' },
            { btn: document.getElementById('filterTutup'), active: status === 'tutup' },
            { btn: document.getElementById('filterArsip'), active: status === 'arsip' },
        ].forEach((item) => {
            if (!item.btn) return;
            item.btn.classList.toggle('bg-blue-600', item.active);
            item.btn.classList.toggle('text-white', item.active);
            item.btn.classList.toggle('hover:bg-blue-700', item.active);
            item.btn.classList.toggle('bg-gray-100', !item.active);
            item.btn.classList.toggle('text-gray-700', !item.active);
            item.btn.classList.toggle('hover:bg-gray-200', !item.active);
        });
    };

    if (searchInput) {
        searchInput.addEventListener('blur', () => {
            setTimeout(() => document.getElementById('geraiSuggest')?.classList.add('hidden'), 200);
        });
    }

    window.sortTable = function (col) {
        const dir = sortState[col] === 'asc' ? 'desc' : 'asc';
        sortState = {};
        sortState[col] = dir;
        document.querySelectorAll('.sort-icon').forEach((el) => {
            el.textContent = el.getAttribute('data-col') === col ? (dir === 'asc' ? ' \u25B2' : ' \u25BC') : '';
        });
        renderGeraiTable();
    };

    function geraiDurasi(g) {
        if (!g.is_active || !g.lama_beroperasi) return '-';
        const parts = [];
        const d = g.lama_beroperasi;
        if (d >= 365) parts.push(`${Math.floor(d / 365)} thn`);
        if (d % 365 >= 30) parts.push(`${Math.floor((d % 365) / 30)} bln`);
        if (parts.length === 0 || d % 30 > 0) parts.push(`${d % 30} hr`);
        return parts.join(' ');
    }

    function formatDate(ymd) {
        if (!ymd) return '-';
        const p = ymd.split('-');
        return `${p[2]}-${p[1]}-${p[0]}`;
    }

    window.confirmGeraiDelete = async function (event, form, id) {
        event.preventDefault();

        try {
            const response = await fetch(`/gerais/${id}/delete-impact`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('impact_failed');

            const impact = await response.json();
            const message = [
                `Arsipkan ${impact.kode_gerai} - ${impact.nama_gerai}?`,
                '',
                'Data berikut tetap tersimpan:',
                `- Laporan Monitoring: ${impact.monitoring}`,
                `- Laporan Import: ${impact.imported}`,
                `- Laporan Monitoring lainnya: ${impact.other_monitoring}`,
                `- Laporan Pra-Monitoring: ${impact.pra_monitoring}`,
                `- Laporan Re-Monitoring: ${impact.re_monitoring}`,
                `- Laporan Evaluasi: ${impact.evaluasi}`,
                `- Data Ranking: ${impact.rankings}`,
                '',
                `Total laporan: ${impact.total_reports}`,
                'Gerai akan hilang dari daftar aktif, tetapi histori tidak dihapus.',
                'Input ulang kode yang sama akan memulihkan gerai dan menyambungkan histori kembali.',
            ].join('\n');

            showConfirm(message, () => {
                form.elements.confirm_delete.value = '1';
                form.submit();
            });
        } catch (error) {
            showAlert('Detail data terkait gagal diperiksa. Gerai tidak dihapus. Coba lagi.');
        }

        return false;
    };

    const actionBtnBase = 'inline-block px-2 sm:px-3 py-1 text-xs font-medium rounded-lg transition-colors cursor-pointer';
    const actionBtnEdit = `${actionBtnBase} btn-amber`;
    const actionBtnQr = `${actionBtnBase} btn-indigo`;
    const actionBtnTutup = `${actionBtnBase} btn-orange`;
    const actionBtnBuka = `${actionBtnBase} btn-green`;
    const actionBtnDanger = `${actionBtnBase} btn-red`;

    function geraiRowHtml(g) {
        const diff = geraiDurasi(g);
        const phone = g.no_telepon && String(g.no_telepon).startsWith('62') ? `0${String(g.no_telepon).slice(2)}` : (g.no_telepon || '-');
        const deleteForm = `<form method="POST" action="/gerais/${g.id}" onsubmit="return confirmGeraiDelete(event, this, ${g.id})" class="inline">`
            + `<input type="hidden" name="_token" value="${csrfToken}"><input type="hidden" name="_method" value="DELETE"><input type="hidden" name="confirm_delete" value="0">`
            + `<button type="submit" class="${actionBtnDanger}">Hapus</button></form>`;

        const statusToggleForm = g.is_active
            ? `<form method="POST" action="/gerais/${g.id}/tutup" data-confirm="Tutup gerai ini?" class="inline"><input type="hidden" name="_token" value="${csrfToken}"><button type="submit" class="${actionBtnTutup}">Tutup</button></form>`
            : `<form method="POST" action="/gerais/${g.id}/buka" data-confirm="Buka kembali gerai ini?" class="inline"><input type="hidden" name="_token" value="${csrfToken}"><button type="submit" class="${actionBtnBuka}">Buka</button></form>`;

        const rowActions = g.is_archived
            ? `<form method="POST" action="/gerais/${g.id}/restore" data-confirm="Pulihkan gerai ini?" class="inline"><input type="hidden" name="_token" value="${csrfToken}"><button type="submit" class="${actionBtnBuka}">Pulihkan</button></form>`
            : `<button onclick="openEditModal(${g.id})" class="${actionBtnEdit}">Edit</button>`
                + `<button onclick="openQrModal(${g.id})" class="${actionBtnQr}" title="QR Rekap Nilai">QR</button>`
                + statusToggleForm + deleteForm;

        return `<tr class="hover:bg-gray-50 ${g.is_archived ? 'bg-purple-50' : (!g.is_active ? 'bg-gray-100' : '')}" data-active="${g.is_active ? '1' : '0'}">`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm font-medium text-gray-800 whitespace-normal break-words">${escapeHtml(g.kode_gerai)}</td>`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm text-gray-600 whitespace-normal break-words">${escapeHtml(g.nama_gerai)}</td>`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm text-gray-600 whitespace-normal break-words">${escapeHtml(g.franchisee)}</td>`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm text-gray-600 whitespace-normal break-words">${escapeHtml(g.user_franchisee || '-')}</td>`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm text-gray-600 whitespace-normal break-words">${escapeHtml(g.kategori_gerai || '-')}</td>`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm text-gray-600 whitespace-nowrap tabular-nums">${escapeHtml(g.jumlah_karyawan)} orang</td>`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm text-gray-600 whitespace-normal break-words">${escapeHtml(g.alamat || '-')}<span class="block mt-0.5 sm:mt-1 text-xs font-medium text-gray-400 break-all">${escapeHtml(g.email || '-')}</span></td>`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm whitespace-nowrap">${
                g.google_maps_url
                    ? `<a href="${escapeHtml(g.google_maps_url)}" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:text-blue-800 hover:underline inline-flex items-center gap-1">Buka Maps <span class="inline-block h-2 w-2 rounded-full ${g.has_coordinates ? 'bg-green-500' : 'bg-amber-400'}" title="${g.has_coordinates ? 'Koordinat tersedia' : 'Koordinat belum terbaca'}"></span></a>`
                    : '<span class="text-gray-400">Belum tersedia</span>'
            }</td>`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm text-gray-600 whitespace-normal break-words text-right tabular-nums">${escapeHtml(phone)}</td>`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm text-gray-600 whitespace-normal break-words tabular-nums">${g.opening_at ? formatDate(g.opening_at) : '-'}</td>`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm text-gray-600 whitespace-normal break-words tabular-nums">${diff}</td>`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm text-gray-600 whitespace-normal break-words">${escapeHtml(g.nama_kota || '-')}</td>`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm text-gray-600 whitespace-normal break-words">${escapeHtml(g.area || '-')}</td>`
            + `<td class="px-3 sm:px-6 py-3 text-xs sm:text-sm whitespace-nowrap">${
                g.is_archived
                    ? '<span class="text-purple-600 font-medium">Arsip</span>'
                    : (g.is_active ? '<span class="text-green-600 font-medium">Aktif</span>' : '<span class="text-gray-800 font-medium">Tutup</span>')
            }</td>`
            + (isReadOnly ? '' : `<td class="mars-table-actions px-3 sm:px-6 py-3 text-right whitespace-nowrap">${rowActions}</td>`)
            + '</tr>';
    }

    let items = [];
    let offsets = [];
    let heights = [];
    let totalH = 0;
    let scrollRaf = null;

    function estimate(item) {
        return item.type === 'header' ? 34 : 50;
    }

    function itemH(i) {
        return heights[i] || estimate(items[i]);
    }

    function getViewport() {
        const sc = document.getElementById('geraiScroll');
        if (sc.scrollHeight > sc.clientHeight) return { top: sc.scrollTop, height: sc.clientHeight };
        const r = sc.getBoundingClientRect();
        return { top: Math.max(0, -r.top), height: window.innerHeight };
    }

    function renderGeraiWindow(depth = 0) {
        const tbody = document.getElementById('geraiTableBody');
        const cols = isReadOnly ? 14 : 15;
        if (items.length === 0) {
            tbody.innerHTML = `<tr><td colspan="${cols}" class="px-3 sm:px-6 py-8 text-center text-sm text-gray-500">Belum ada data gerai.</td></tr>`;
            return;
        }
        const vp = getViewport();
        const buf = 600;
        const startPx = Math.max(0, vp.top - buf);
        const endPx = vp.top + vp.height + buf;
        let start = 0;
        let end = items.length - 1;
        for (let i = 0; i < items.length; i++) {
            if (offsets[i] + itemH(i) > startPx) {
                start = i;
                break;
            }
        }
        for (let i = items.length - 1; i >= 0; i--) {
            if (offsets[i] < endPx) {
                end = i;
                break;
            }
        }
        const rows = [`<tr class="gerai-spacer"><td colspan="${cols}" style="height:${Math.max(0, Math.round(offsets[start]))}px;padding:0;border:none"></td></tr>`];
        for (let i = start; i <= end; i++) {
            rows.push(items[i].type === 'header'
                ? `<tr class="border-t-2 border-gray-400"><td colspan="${cols}" class="px-3 sm:px-6 py-2 bg-gray-200/60 text-xs font-semibold text-gray-600 uppercase tracking-wide">${escapeHtml(items[i].label)}</td></tr>`
                : geraiRowHtml(items[i].g));
        }
        const bottom = totalH - (offsets[end] + itemH(end));
        rows.push(`<tr class="gerai-spacer"><td colspan="${cols}" style="height:${Math.max(0, Math.round(bottom))}px;padding:0;border:none"></td></tr>`);
        tbody.innerHTML = rows.join('');

        let j = 0;
        for (let i = 0; i < tbody.children.length; i++) {
            if (tbody.children[i].classList.contains('gerai-spacer')) continue;
            heights[start + j] = tbody.children[i].offsetHeight;
            j++;
        }
        let h = 0;
        for (let i = 0; i < items.length; i++) {
            offsets[i] = h;
            h += itemH(i);
        }
        totalH = h;

        if (depth < 2) {
            let ns = 0;
            let ne = items.length - 1;
            for (let i = 0; i < items.length; i++) {
                if (offsets[i] + itemH(i) > startPx) {
                    ns = i;
                    break;
                }
            }
            for (let i = items.length - 1; i >= 0; i--) {
                if (offsets[i] < endPx) {
                    ne = i;
                    break;
                }
            }
            if (ns !== start || ne !== end) renderGeraiWindow(depth + 1);
        }
    }

    function renderGeraiTable() {
        const q = (searchInput?.value || '').toLowerCase();
        const status = currentGeraiStatus;
        let sortCol = null;
        let sortDir = 'asc';
        for (const k in sortState) {
            sortCol = k;
            sortDir = sortState[k];
        }

        const matched = geraiData.filter((g) => {
            const match = q ? (
                g.kode_gerai.toLowerCase().includes(q)
                || g.nama_gerai.toLowerCase().includes(q)
                || (g.franchisee || '').toLowerCase().includes(q)
                || (g.alamat || '').toLowerCase().includes(q)
                || (g.kategori_gerai || '').toLowerCase().includes(q)
            ) : true;
            const st = status === 'aktif'
                ? (g.is_active && !g.is_archived)
                : (status === 'tutup' ? (!g.is_active && !g.is_archived) : (status === 'arsip' ? g.is_archived : !g.is_archived));
            return match && st;
        });

        const groupSort = (list) => {
            if (!sortCol || sortCol === 'status') return list;
            const col = sortCol;
            const dir = sortDir;
            return list.slice().sort((a, b) => {
                const va = a[col];
                const vb = b[col];
                let r;
                if (col === 'jumlah_karyawan') r = Number(va || 0) - Number(vb || 0);
                else if (col === 'lama_beroperasi') r = (va || -1) - (vb || -1);
                else if (col === 'opening_at') r = (va || ' ').localeCompare(vb || ' ');
                else r = String(va || '').localeCompare(String(vb || ''));
                return dir === 'asc' ? r : -r;
            });
        };

        const active = groupSort(matched.filter((g) => g.is_active && !g.is_archived));
        const closed = groupSort(matched.filter((g) => !g.is_active && !g.is_archived));
        const archived = groupSort(matched.filter((g) => g.is_archived));
        const closedFirst = sortCol === 'status' && sortDir === 'desc';
        const groups = status === 'arsip' ? [archived] : (closedFirst ? [closed, active] : [active, closed]);
        const groupLabels = status === 'arsip' ? ['Gerai Diarsipkan'] : (closedFirst ? ['Gerai Tutup', 'Gerai Buka'] : ['Gerai Buka', 'Gerai Tutup']);

        const nextItems = [];
        groups.forEach((group, gi) => {
            if (group.length === 0) return;
            if (gi > 0 && nextItems.length > 0) nextItems.push({ type: 'header', label: groupLabels[gi] });
            group.forEach((g) => nextItems.push({ type: 'row', g }));
        });
        items = nextItems;
        heights = [];
        offsets = [];
        let h = 0;
        for (let i = 0; i < items.length; i++) {
            offsets.push(h);
            h += estimate(items[i]);
        }
        totalH = h;

        const sc = document.getElementById('geraiScroll');
        if (sc) sc.scrollTop = 0;
        renderGeraiWindow(0);
    }

    const scrollEl = document.getElementById('geraiScroll');
    if (scrollEl) {
        scrollEl.addEventListener('scroll', () => {
            if (scrollRaf) return;
            scrollRaf = requestAnimationFrame(() => {
                scrollRaf = null;
                renderGeraiWindow(0);
            });
        });
    }
    window.addEventListener('scroll', () => {
        if (scrollRaf) return;
        scrollRaf = requestAnimationFrame(() => {
            scrollRaf = null;
            renderGeraiWindow(0);
        });
    }, { passive: true });

    window.filterGeraiByStatus('aktif');
})();
