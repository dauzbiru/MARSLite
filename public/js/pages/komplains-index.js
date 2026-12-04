(() => {
    const configEl = document.getElementById('komplainsIndexConfig');
    const dataEl = document.getElementById('komplainsIndexData');
    if (!dataEl) return;

    const payload = JSON.parse(dataEl.textContent || '{}');
    const komplainData = payload.komplains || [];
    const geraiData = payload.gerais || [];
    const suggestData = payload.suggest || [];

    try {
        flatpickr('.fp-date', {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd M Y',
            locale: 'id',
            disableMobile: true,
        });
    } catch (e) {
        console.error('Flatpickr init failed:', e);
    }

    function renderGeraiSuggest(listId, query, onSelect) {
        const list = document.getElementById(listId);
        list.innerHTML = '';
        const val = (query || '').toLowerCase();
        const items = geraiData.filter((g) => (
            g.kode_gerai.toLowerCase().includes(val) || g.nama_gerai.toLowerCase().includes(val)
        ));
        if (items.length === 0) {
            list.classList.add('hidden');
            return;
        }
        items.forEach((item) => {
            const li = document.createElement('li');
            li.className = 'px-3 py-2 cursor-pointer hover:bg-blue-50 text-sm';
            const code = document.createElement('span');
            code.className = 'font-medium text-gray-800';
            code.textContent = item.kode_gerai;
            const name = document.createElement('span');
            name.className = 'text-gray-500';
            name.textContent = ` - ${item.nama_gerai}`;
            li.append(code, name);
            li.addEventListener('mousedown', (e) => {
                e.preventDefault();
                onSelect(item);
                list.classList.add('hidden');
            });
            list.appendChild(li);
        });
        list.classList.remove('hidden');
    }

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

    window.openCreateModal = function () {
        window.closeFab();
        document.querySelector('#createModal form')?.reset();
        document.getElementById('createModal').classList.remove('hidden');
    };

    window.closeCreateModal = function () {
        document.getElementById('createModal').classList.add('hidden');
    };

    window.openCategoryModal = function () {
        window.closeFab();
        document.getElementById('categoryModal')?.classList.remove('hidden');
    };

    window.closeCategoryModal = function () {
        document.getElementById('categoryModal')?.classList.add('hidden');
    };

    if (configEl?.dataset.hasCategoryErrors === '1') {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', window.openCategoryModal);
        } else {
            window.openCategoryModal();
        }
    }

    const createForm = document.querySelector('#createModal form');
    if (createForm) {
        createForm.addEventListener('submit', (e) => {
            const tanggal = document.getElementById('create_tanggal_komplain').value.trim();
            const kode = document.getElementById('create_kode_gerai').value.trim();
            const nama = document.getElementById('create_nama_gerai').value.trim();
            const uraian = document.querySelector('#createModal textarea[name="uraian"]').value.trim();
            if (!tanggal) {
                e.preventDefault();
                showAlert('Tanggal Komplain wajib diisi.');
                return;
            }
            if (!kode) {
                e.preventDefault();
                showAlert('Kode Gerai wajib diisi.');
                return;
            }
            if (!nama) {
                e.preventDefault();
                showAlert('Nama Gerai wajib diisi.');
                return;
            }
            if (!uraian) {
                e.preventDefault();
                showAlert('Uraian Komplain wajib diisi.');
            }
        });
    }

    window.openEditModal = function (id) {
        window.closeFab();
        const k = komplainData.find((x) => x.id === id);
        if (!k) return;
        document.getElementById('editForm').action = `/komplain/${id}`;
        const fpKC = document.getElementById('edit_tanggal_komplain')._flatpickr;
        if (fpKC) fpKC.setDate(k.tanggal_komplain, true);
        document.getElementById('edit_kode_gerai').value = k.kode_gerai;
        document.getElementById('edit_nama_gerai').value = k.nama_gerai;
        document.getElementById('edit_uraian').value = k.uraian;
        document.getElementById('edit_media_laporan').value = k.media_laporan;
        document.getElementById('edit_kategori_laporan').value = k.kategori_laporan;
        document.getElementById('edit_prioritas').value = k.prioritas;
        setTimeout(() => {
            const el = document.getElementById('edit_uraian');
            el.style.height = 'auto';
            el.style.height = `${el.scrollHeight}px`;
        }, 0);
        document.getElementById('editModal').classList.remove('hidden');
    };

    window.closeEditModal = function () {
        document.getElementById('editModal').classList.add('hidden');
    };

    let currentStatusFilter = configEl?.dataset.selectedStatus || '';
    const indexUrl = configEl?.dataset.indexUrl || '/komplain';
    const searchInput = document.getElementById('searchKomplain');
    let searchNavTimer = null;

    function buildFilterUrl(overrides = {}) {
        const params = new URLSearchParams();
        const status = overrides.status !== undefined ? overrides.status : currentStatusFilter;
        const media = overrides.media !== undefined ? overrides.media : (document.getElementById('filterMedia')?.value || '');
        const jenisGerai = overrides.jenis_gerai !== undefined ? overrides.jenis_gerai : (document.getElementById('filterJenisGerai')?.value || '');
        const search = overrides.search !== undefined ? overrides.search : (searchInput?.value || '').trim();

        if (status) params.set('status', status);
        if (media) params.set('media', media);
        if (jenisGerai) params.set('jenis_gerai', jenisGerai);
        if (search) params.set('search', search);

        const qs = params.toString();
        return qs ? `${indexUrl}?${qs}` : indexUrl;
    }

    window.applyServerFilters = function (overrides = {}) {
        window.location.href = buildFilterUrl(overrides);
    };

    window.filterKomplain = function (q) {
        const query = (q || '').toLowerCase();
        const list = document.getElementById('komplainSuggest');
        if (list) {
            list.innerHTML = '';
            if (!query) {
                list.classList.add('hidden');
            } else {
                const matches = suggestData.filter((item) => item.search.toLowerCase().includes(query)).slice(0, 8);
                if (matches.length === 0) {
                    list.classList.add('hidden');
                } else {
                    matches.forEach((item) => {
                        const li = document.createElement('li');
                        li.className = 'px-3 py-2 cursor-pointer hover:bg-blue-50 text-sm';
                        const primary = document.createElement('span');
                        primary.className = 'font-medium text-gray-800';
                        primary.textContent = item.primary;
                        li.appendChild(primary);
                        if (item.secondary) {
                            const secondary = document.createElement('span');
                            secondary.className = 'text-gray-500';
                            secondary.textContent = ` - ${item.secondary}`;
                            li.appendChild(secondary);
                        }
                        li.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            if (searchInput) searchInput.value = item.primary;
                            list.classList.add('hidden');
                            window.applyServerFilters({ search: item.primary });
                        });
                        list.appendChild(li);
                    });
                    const btn = searchInput?.parentElement?.querySelector('button');
                    if (btn && typeof positionSuggest === 'function') {
                        positionSuggest(btn, 'komplainSuggest');
                    }
                    list.classList.remove('hidden');
                }
            }
        }

        clearTimeout(searchNavTimer);
        searchNavTimer = setTimeout(() => {
            window.applyServerFilters({ search: (q || '').trim() });
        }, 450);
    };

    if (searchInput) {
        if (searchInput.value.trim() !== '') {
            searchInput.classList.add('mars-search-open', 'px-3', 'border', 'border-gray-300', 'opacity-100', 'pointer-events-auto');
            searchInput.classList.remove('w-0', 'px-0', 'border-0', 'opacity-0', 'pointer-events-none');
        }
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(searchNavTimer);
                window.applyServerFilters({ search: searchInput.value.trim() });
            }
        });
        searchInput.addEventListener('blur', () => {
            setTimeout(() => document.getElementById('komplainSuggest')?.classList.add('hidden'), 200);
        });
    }

    window.filterByStatus = function (status) {
        currentStatusFilter = status;
        window.applyServerFilters({ status });
    };

    document.querySelectorAll('.uraian-truncate').forEach((el) => {
        if (el.scrollHeight > el.clientHeight + 2) {
            el.nextElementSibling?.classList.remove('hidden');
        }
    });

    let yearModalType = '';

    window.openYearModal = function (type) {
        window.closeFab();
        yearModalType = type;
        document.getElementById('yearModalDesc').textContent = type === 'excel'
            ? 'Download data komplain dalam format Excel'
            : 'Download data komplain dalam format PDF';
        document.getElementById('yearModal').classList.remove('hidden');
        return false;
    };

    window.closeYearModal = function () {
        document.getElementById('yearModal').classList.add('hidden');
    };

    window.downloadWithYear = function () {
        const year = document.getElementById('yearSelect').value;
        const jenisGerai = document.getElementById('filterJenisGerai').value;
        let url = yearModalType === 'excel' ? '/komplain/excel/all' : '/komplain/pdf/all';
        const params = new URLSearchParams();
        if (year !== 'all') params.set('year', year);
        if (jenisGerai === 'Gerai Sendiri') params.set('jenis_gerai', 'gerai-sendiri');
        if (jenisGerai === 'Franchisee') params.set('jenis_gerai', 'franchisee');
        if (params.toString()) url += `?${params.toString()}`;
        window.open(url, '_blank');
        window.closeYearModal();
    };

    ['create', 'edit'].forEach((prefix) => {
        const input = document.getElementById(`${prefix}_kode_gerai`);
        const namaInput = document.getElementById(`${prefix}_nama_gerai`);
        const suggestId = `${prefix}GeraiSuggest`;
        if (!input || !namaInput) return;
        input.addEventListener('focus', function () {
            renderGeraiSuggest(suggestId, this.value, (item) => {
                input.value = item.kode_gerai;
                namaInput.value = item.nama_gerai;
            });
        });
        input.addEventListener('input', function () {
            renderGeraiSuggest(suggestId, this.value, (item) => {
                input.value = item.kode_gerai;
                namaInput.value = item.nama_gerai;
            });
        });
        input.addEventListener('blur', () => {
            setTimeout(() => document.getElementById(suggestId)?.classList.add('hidden'), 200);
        });
    });

})();
