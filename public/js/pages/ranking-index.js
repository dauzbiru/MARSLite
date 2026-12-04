(function () {
    var fabToggle = document.getElementById('fabToggle');
    var fabActions = document.getElementById('fabActions');
    var fabIcon = document.getElementById('fabIcon');
    var configEl = document.getElementById('rankingIndexConfig');
    var suggestEl = document.getElementById('rankingIndexSuggestData');
    var searchInput = document.getElementById('searchRanking');
    var suggestData = [];
    var rankingSearchUrl = configEl ? (configEl.dataset.searchUrl || '/daftar-nilai') : '/daftar-nilai';
    var initialSearch = configEl ? (configEl.dataset.search || '') : '';

    if (suggestEl) {
        try {
            suggestData = JSON.parse(suggestEl.textContent || '[]');
        } catch (_) {
            suggestData = [];
        }
    }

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

    if (fabToggle) {
        fabToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = fabActions && fabActions.classList.contains('opacity-100');
            if (isOpen) {
                window.closeFab();
            } else {
                window.openFab();
            }
        });
    }

    document.addEventListener('click', function (e) {
        if (fabActions && fabActions.classList.contains('opacity-100') && !e.target.closest('#fabMenu')) {
            window.closeFab();
        }
    });

    function goToRankingSearch(q) {
        var trimmed = (q || '').trim();
        window.location.href = rankingSearchUrl + (trimmed ? '?search=' + encodeURIComponent(trimmed) : '');
    }

    window.suggestRanking = function (q) {
        var query = (q || '').toLowerCase();
        var list = document.getElementById('rankingSuggest');
        if (!list) return;
        list.innerHTML = '';
        if (!query) {
            list.classList.add('hidden');
            return;
        }
        var matches = suggestData.filter(function (item) {
            return (item.search || '').toLowerCase().indexOf(query) !== -1;
        }).slice(0, 8);
        if (matches.length === 0) {
            list.classList.add('hidden');
            return;
        }
        matches.forEach(function (item) {
            var li = document.createElement('li');
            li.className = 'px-3 py-2 cursor-pointer hover:bg-blue-50 text-sm';
            var primary = document.createElement('span');
            primary.className = 'font-medium text-gray-800';
            primary.textContent = item.primary;
            li.appendChild(primary);
            if (item.secondary) {
                var secondary = document.createElement('span');
                secondary.className = 'text-gray-500';
                secondary.textContent = ' - ' + item.secondary;
                li.appendChild(secondary);
            }
            li.addEventListener('mousedown', function (e) {
                e.preventDefault();
                goToRankingSearch(item.primary);
            });
            list.appendChild(li);
        });
        var btn = searchInput ? searchInput.parentElement.querySelector('button') : null;
        if (btn && typeof positionSuggest === 'function') {
            positionSuggest(btn, 'rankingSuggest');
        }
        list.classList.remove('hidden');
    };

    if (searchInput) {
        searchInput.addEventListener('blur', function () {
            setTimeout(function () {
                var list = document.getElementById('rankingSuggest');
                if (list) list.classList.add('hidden');
            }, 200);
        });

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                goToRankingSearch(this.value);
            }
        });

        if (initialSearch) {
            searchInput.value = initialSearch;
        }
    }

    window.openEditModal = function (id, nama, nilai, tanggal, petugas) {
        window.closeFab();
        document.getElementById('editForm').action = '/daftar-nilai/' + id;
        document.getElementById('editGeraiName').textContent = nama;
        document.getElementById('editNilai').value = nilai;
        document.getElementById('editTanggal').value = tanggal;
        document.getElementById('editPetugas').value = petugas;
        window.MARS.openModal('editModal');
    };

    window.closeEditModal = function () {
        window.MARS.closeModal('editModal');
    };

    window.openDownloadModal = function () {
        window.closeFab();
        window.MARS.openModal('downloadModal');
    };

    window.closeDownloadModal = function () {
        window.MARS.closeModal('downloadModal');
    };

    window.openHapusPeriodeModal = function () {
        window.closeFab();
        window.MARS.openModal('hapusPeriodeModal');
    };

    window.closeHapusPeriodeModal = function () {
        window.MARS.closeModal('hapusPeriodeModal');
    };
})();
