(function () {
    const dataEl = document.getElementById('pgsPageData');
    const pageData = dataEl ? JSON.parse(dataEl.textContent || '{}') : { suggestData: [], pgData: [] };
    const suggestData = pageData.suggestData || [];
    const pgData = pageData.pgData || [];

    const fabToggle = document.getElementById('fabToggle');
    const fabActions = document.getElementById('fabActions');
    const fabIcon = document.getElementById('fabIcon');

    function closeFab() {
        if (!fabActions || !fabIcon) return;
        fabActions.classList.remove('opacity-100', 'scale-100', 'pointer-events-auto');
        fabActions.classList.add('opacity-0', 'scale-0', 'pointer-events-none');
        fabIcon.classList.remove('rotate-45');
    }

    function openFab() {
        if (!fabActions || !fabIcon) return;
        fabActions.classList.remove('opacity-0', 'scale-0', 'pointer-events-none');
        fabActions.classList.add('opacity-100', 'scale-100', 'pointer-events-auto');
        fabIcon.classList.add('rotate-45');
    }

    if (fabToggle) {
        fabToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            if (fabActions.classList.contains('opacity-100')) closeFab();
            else openFab();
        });
        document.addEventListener('click', function (e) {
            if (fabActions.classList.contains('opacity-100') && !e.target.closest('#fabMenu')) closeFab();
        });
    }

    window.openCreateModal = function () {
        closeFab();
        document.getElementById('create_nama_pg').value = '';
        document.getElementById('create_kota').value = '';
        document.getElementById('create_no_telepon').value = '';
        window.MARS.openModal('createModal');
    };
    window.closeCreateModal = function () { window.MARS.closeModal('createModal'); };

    window.openEditModal = function (id) {
        closeFab();
        const p = pgData.find(function (x) { return x.id === id; });
        if (!p) return;
        document.getElementById('editForm').action = '/pgs/' + id;
        document.getElementById('edit_nama_pg').value = p.nama_pg;
        document.getElementById('edit_kota').value = p.kota;
        document.getElementById('edit_no_telepon').value = p.no_telepon;
        window.MARS.openModal('editModal');
    };
    window.closeEditModal = function () { window.MARS.closeModal('editModal'); };

    window.openImportModal = function () {
        closeFab();
        window.MARS.openModal('importModal');
    };
    window.closeImportModal = function () { window.MARS.closeModal('importModal'); };

    window.filterPg = function (q) {
        q = q.toLowerCase();
        document.querySelectorAll('#pgTableBody tr').forEach(function (row) {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
        const list = document.getElementById('pgSuggest');
        list.innerHTML = '';
        if (!q) { list.classList.add('hidden'); return; }
        const matches = suggestData.filter(function (item) {
            return item.search.toLowerCase().includes(q);
        }).slice(0, 8);
        if (matches.length === 0) { list.classList.add('hidden'); return; }
        matches.forEach(function (item) {
            const li = document.createElement('li');
            li.className = 'px-3 py-2 cursor-pointer hover:bg-blue-50 text-sm';
            const primary = document.createElement('span');
            primary.className = 'font-medium text-gray-800';
            primary.textContent = item.primary;
            li.appendChild(primary);
            if (item.secondary) {
                const secondary = document.createElement('span');
                secondary.className = 'text-gray-500';
                secondary.textContent = ' - ' + item.secondary;
                li.appendChild(secondary);
            }
            li.addEventListener('mousedown', function (e) {
                e.preventDefault();
                document.getElementById('searchPg').value = item.primary;
                list.classList.add('hidden');
                window.filterPg(item.primary);
            });
            list.appendChild(li);
        });
        const btn = document.getElementById('searchPg').parentElement.querySelector('button');
        positionSuggest(btn, 'pgSuggest');
        list.classList.remove('hidden');
    };

    const searchPg = document.getElementById('searchPg');
    if (searchPg) {
        searchPg.addEventListener('blur', function () {
            setTimeout(function () { document.getElementById('pgSuggest').classList.add('hidden'); }, 200);
        });
    }
})();
