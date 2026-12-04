(function () {
    'use strict';

    var dataEl = document.getElementById('monitoringSelectGeraiData');
    if (!dataEl) {
        return;
    }

    var pageData = JSON.parse(dataEl.textContent || '{}');
    var suggestData = pageData.suggestData || [];
    var prefix = pageData.prefix || 'monitoring';
    var showAll = false;
    var pairingOn = false;

    localStorage.removeItem('pairingOn');

    window.marsPostEvaluasi = function (id) {
        var f = document.createElement('form');
        f.method = 'POST';
        f.action = '/evaluasi/checkin/' + id;
        var t = document.createElement('input');
        t.type = 'hidden';
        t.name = '_token';
        t.value = window.MARS ? window.MARS.csrfToken() : document.querySelector('meta[name="csrf-token"]').content;
        f.appendChild(t);
        document.body.appendChild(f);
        f.submit();
    };

    function applyFilters() {
        var searchEl = document.getElementById('searchGerai');
        var q = searchEl ? searchEl.value.toLowerCase() : '';
        document.querySelectorAll('#geraiTableBody tr').forEach(function (row) {
            if (!row.dataset.active) {
                return;
            }
            var text = row.textContent.toLowerCase();
            var matchSearch = text.includes(q);
            var matchActive = showAll || row.dataset.active === '1';
            var isPending = row.dataset.pending === '1';

            if (isPending && pairingOn) {
                row.className = 'hover:bg-blue-50 active:bg-blue-200 cursor-pointer transition-colors';
                row.querySelectorAll('td').forEach(function (td) {
                    td.classList.remove('text-orange-400');
                    td.classList.add('text-gray-800');
                });
                row.querySelectorAll('td:last-child .pending-label').forEach(function (el) { el.classList.add('hidden'); });
                row.querySelectorAll('td:last-child .normal-label').forEach(function (el) { el.classList.remove('hidden'); });
                if (!row.getAttribute('onclick')) {
                    var pairingParam = pairingOn ? '?pairing=1' : '';
                    row.setAttribute('onclick', "window.location='/" + prefix + "/checkin/" + row.dataset.geraiId + pairingParam + "'");
                }
            } else if (isPending && !pairingOn) {
                row.className = 'hover:bg-gray-50 bg-orange-50';
                row.querySelectorAll('td').forEach(function (td) {
                    td.classList.add('text-orange-400');
                    td.classList.remove('text-gray-800');
                });
                row.querySelectorAll('td:last-child .pending-label').forEach(function (el) { el.classList.remove('hidden'); });
                row.querySelectorAll('td:last-child .normal-label').forEach(function (el) { el.classList.add('hidden'); });
                row.removeAttribute('onclick');
            }

            row.style.display = (!matchSearch || !matchActive) ? 'none' : '';
        });
    }

    window.toggleGeraiFilter = function () {
        showAll = !showAll;
        pairingOn = showAll;
        var btn = document.getElementById('toggleAllGerai');
        if (btn) {
            btn.setAttribute('aria-checked', showAll ? 'true' : 'false');
        }
        var dot = document.getElementById('toggleDot');
        var labelOff = document.getElementById('toggleLabelOff');
        var labelOn = document.getElementById('toggleLabelOn');
        if (showAll) {
            btn.classList.add('bg-blue-500');
            btn.classList.remove('bg-gray-300');
            dot.classList.add('translate-x-6');
            labelOff.classList.add('opacity-0');
            labelOff.classList.remove('opacity-100');
            labelOn.classList.add('opacity-100');
            labelOn.classList.remove('opacity-0');
        } else {
            btn.classList.remove('bg-blue-500');
            btn.classList.add('bg-gray-300');
            dot.classList.remove('translate-x-6');
            labelOff.classList.remove('opacity-0');
            labelOff.classList.add('opacity-100');
            labelOn.classList.remove('opacity-100');
            labelOn.classList.add('opacity-0');
        }
        applyFilters();
    };

    window.filterGerai = function (q) {
        q = q.toLowerCase();
        applyFilters();
        var list = document.getElementById('selectGeraiSuggest');
        list.innerHTML = '';
        if (!q) {
            list.classList.add('hidden');
            return;
        }
        var matches = suggestData.filter(function (item) {
            return item.search.toLowerCase().includes(q);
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
                document.getElementById('searchGerai').value = item.primary;
                list.innerHTML = '';
                list.classList.add('hidden');
                applyFilters();
            });
            list.appendChild(li);
        });
        var btn = document.getElementById('searchGerai').parentElement.querySelector('button');
        positionSuggest(btn, 'selectGeraiSuggest');
        list.classList.remove('hidden');
    };

    var searchEl = document.getElementById('searchGerai');
    if (searchEl) {
        searchEl.addEventListener('blur', function () {
            setTimeout(function () {
                document.getElementById('selectGeraiSuggest').classList.add('hidden');
            }, 200);
        });
    }
})();
