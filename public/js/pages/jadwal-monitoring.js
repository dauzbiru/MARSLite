/**
 * Halaman Jadwal Monitoring (/jadwal-monitoring)
 * Mengelola pencarian jadwal, auto-scroll ke jadwal Hari Ini / Besok saat dibuka, dan modal import.
 */
(function () {
    'use strict';

    var jadwalSuggestData = window.MARS_JADWAL_SUGGEST_DATA || [];

    function filterJadwal(q) {
        q = (q || '').toLowerCase().trim();
        var visible = 0;
        document.querySelectorAll('#jadwalTableBody tr:not(.empty-row)').forEach(function (row) {
            var matches = row.textContent.toLowerCase().includes(q);
            row.style.display = matches ? '' : 'none';
            if (matches) visible++;
        });

        var noResults = document.getElementById('jadwalNoResults');
        if (noResults) noResults.classList.toggle('hidden', visible > 0 || !q);

        var list = document.getElementById('jadwalSuggest');
        if (!list) return;
        list.innerHTML = '';
        if (!q) {
            list.classList.add('hidden');
            return;
        }

        var matches = jadwalSuggestData.filter(function (item) {
            return (item.search || '').toLowerCase().includes(q);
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
            var secondary = document.createElement('span');
            secondary.className = 'text-gray-500';
            secondary.textContent = ' - ' + item.secondary;
            li.append(primary, secondary);
            li.addEventListener('mousedown', function (e) {
                e.preventDefault();
                var searchInput = document.getElementById('searchJadwal');
                if (searchInput) searchInput.value = item.primary;
                list.classList.add('hidden');
                filterJadwal(item.primary);
            });
            list.appendChild(li);
        });

        var searchInput = document.getElementById('searchJadwal');
        var btn = searchInput && searchInput.parentElement ? searchInput.parentElement.querySelector('button') : null;
        if (btn && typeof window.positionSuggest === 'function') {
            window.positionSuggest(btn, 'jadwalSuggest');
        }
        list.classList.remove('hidden');
    }

    function scrollToJadwalDay(status, smooth) {
        var selector = status === 'tomorrow'
            ? '#jadwalTableBody tr.mars-jadwal-row-tomorrow'
            : '#jadwalTableBody tr.mars-jadwal-row-today';
        var targetRow = document.querySelector(selector);
        if (!targetRow && status === 'today') {
            targetRow = document.querySelector('#jadwalTableBody tr.mars-jadwal-row-tomorrow');
        }
        if (!targetRow) return false;

        var container = document.getElementById('jadwalScrollContainer');
        var behavior = smooth ? 'smooth' : 'auto';

        if (container && container.scrollHeight > container.clientHeight + 10) {
            var thead = container.querySelector('thead');
            var headerHeight = thead ? thead.offsetHeight : 44;
            var containerRect = container.getBoundingClientRect();
            var rowRect = targetRow.getBoundingClientRect();
            var targetTop = container.scrollTop + (rowRect.top - containerRect.top) - headerHeight - 8;
            container.scrollTo({
                top: Math.max(0, targetTop),
                behavior: behavior,
            });
        } else {
            var yOffset = -130;
            var y = targetRow.getBoundingClientRect().top + window.pageYOffset + yOffset;
            window.scrollTo({
                top: Math.max(0, y),
                behavior: behavior,
            });
        }

        return true;
    }

    function openImportModal() {
        var modal = document.getElementById('importModal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeImportModal() {
        var modal = document.getElementById('importModal');
        if (modal) modal.classList.add('hidden');
    }

    window.filterJadwal = filterJadwal;
    window.scrollToJadwalDay = scrollToJadwalDay;
    window.openImportModal = openImportModal;
    window.closeImportModal = closeImportModal;

    var searchEl = document.getElementById('searchJadwal');
    if (searchEl) {
        searchEl.addEventListener('blur', function () {
            setTimeout(function () {
                var list = document.getElementById('jadwalSuggest');
                if (list) list.classList.add('hidden');
            }, 200);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        requestAnimationFrame(function () {
            scrollToJadwalDay('today', true);
        });
    });
})();
