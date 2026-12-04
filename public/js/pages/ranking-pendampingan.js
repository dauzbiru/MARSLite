(function () {
    var dataEl = document.getElementById('pendampinganData');
    var pageData = {};
    if (dataEl) {
        try {
            pageData = JSON.parse(dataEl.textContent || '{}');
        } catch (_) {
            pageData = {};
        }
    }

    var activePendampinganFilter = 'all';
    var pendampinganSearchQuery = '';
    var currentReportId = null;
    var confirmCallback = null;
    var currentGeraiData = {};
    var waTemplateServer = pageData.waTemplate || '';
    var selectedPeriod = pageData.selectedPeriod || '';
    var esc = function (s) {
        return window.MARS.escapeHtml(s);
    };

    function applyPendampinganFilters() {
        document.querySelectorAll('#pendampinganTable tbody tr').forEach(function (row) {
            var status = row.querySelector('.wa-status');
            var isSelesai = status && status.textContent.trim() === 'Selesai';
            var matchesStatus = activePendampinganFilter === 'all' ||
                (activePendampinganFilter === 'selesai' && isSelesai) ||
                (activePendampinganFilter === 'belum' && !isSelesai);
            var matchesSearch = !pendampinganSearchQuery || row.textContent.toLowerCase().indexOf(pendampinganSearchQuery) !== -1;
            row.style.display = matchesStatus && matchesSearch ? '' : 'none';
        });
    }

    window.filterPendampingan = function (filter) {
        activePendampinganFilter = filter;
        document.querySelectorAll('.filter-btn').forEach(function (btn) {
            var active = btn.dataset.filter === filter;
            btn.className = 'filter-btn px-3 py-1.5 rounded-full text-xs font-medium focus:outline-none cursor-pointer transition-colors ' +
                (active ? 'bg-blue-600 text-white hover:bg-blue-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200');
        });
        applyPendampinganFilters();
    };

    window.searchPendampingan = function (value) {
        pendampinganSearchQuery = value.trim().toLowerCase();
        applyPendampinganFilters();
    };

    function getWaTemplate() {
        return waTemplateServer;
    }

    (function refreshWaTemplate() {
        var xhr = new XMLHttpRequest();
        xhr.open('GET', '/gerai-pendampingan/wa-template');
        xhr.onload = function () {
            if (xhr.status === 200) {
                try {
                    waTemplateServer = JSON.parse(xhr.responseText).template;
                } catch (_) {}
            }
        };
        xhr.send();
    })();

    function saveTemplateToServer(value, done) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '/gerai-pendampingan/wa-template');
        xhr.setRequestHeader('Content-Type', 'application/json');
        xhr.setRequestHeader('X-CSRF-TOKEN', window.MARS.csrfToken());
        xhr.onload = function () {
            if (xhr.status === 200) {
                waTemplateServer = value;
                if (done) done(true);
            } else if (done) {
                done(false);
            }
        };
        xhr.onerror = function () {
            if (done) done(false);
        };
        xhr.send(JSON.stringify({ value: value }));
    }

    window.insertPlaceholder = function (tag) {
        var ta = document.getElementById('customMessageInput');
        if (!ta) return;
        var pos = ta.selectionStart;
        var text = ta.value;
        ta.value = text.slice(0, pos) + tag + text.slice(pos);
        ta.focus();
        ta.selectionStart = ta.selectionEnd = pos + tag.length;
    };

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.wa-btn');
        if (btn) {
            var gerai = btn.dataset.gerai;
            var phone = btn.dataset.phone;
            var reportId = btn.dataset.reportId;
            var finding = {};
            try {
                finding = JSON.parse(atob(btn.dataset.finding));
            } catch (_) {}
            currentGeraiData = {
                kode_gerai: btn.dataset.kode || '',
                nama_gerai: btn.dataset.nama || '',
                franchisee: btn.dataset.franchisee || '',
                grade: btn.dataset.grade || '',
                nilai: btn.dataset.nilai || ''
            };
            openTemuanModal(gerai, finding, phone, reportId);
        }
    });

    document.addEventListener('click', function (e) {
        var el = e.target.closest('.wa-status');
        if (!el) return;
        var reportId = el.dataset.reportId;
        var isSent = el.textContent.trim() === 'Selesai';
        var msg = isSent ? 'Ubah status WA menjadi Belum?' : 'Tandai WA sudah dikirim?';
        confirmAction(msg, function () {
            toggleWaSent(reportId, el);
        });
    });

    function confirmAction(message, callback) {
        document.getElementById('confirmMessage').textContent = message;
        confirmCallback = callback;
        window.MARS.openModal('confirmModal');
    }

    window.closeConfirmModal = function () {
        window.MARS.closeModal('confirmModal');
        confirmCallback = null;
    };

    var okBtn = document.getElementById('confirmOkBtn');
    if (okBtn) {
        okBtn.addEventListener('click', function () {
            if (confirmCallback) confirmCallback();
            window.closeConfirmModal();
        });
    }

    function openTemuanModal(gerai, f, number, reportId) {
        currentReportId = reportId;
        document.getElementById('temuanGeraiLabel').textContent = gerai;
        document.getElementById('waNumber').value = number || '';
        document.getElementById('waError').classList.add('hidden');

        var html = '';
        if (!f || (!f.major && !f.minor && !f.pengawas && !f.rata_rata_aj && !f.mesin_ozon && !f.peringatan_awal && !f.note && !f.kondisi_cat && !f.kondisi_awning && !f.kondisi_vinyl && !f.kondisi_stiker_kaca && (!f.penjelasan_isi || !Object.values(f.penjelasan_isi).some(function (t) { return t && t.trim(); })) && (!f.penjelasan_isi_3 || !Object.values(f.penjelasan_isi_3).some(function (t) { return t && t.trim(); })))) {
            html = '<p class="text-gray-400 italic">Belum ada temuan monitoring.</p>';
        } else {
            if (f.major) html += '<div><p class="text-xs font-medium text-gray-500">Major</p><p class="whitespace-pre-wrap break-words">' + esc(f.major) + '</p></div>';
            if (f.minor) html += '<div><p class="text-xs font-medium text-gray-500">Minor</p><p class="whitespace-pre-wrap break-words">' + esc(f.minor) + '</p></div>';
            var hasPeringatan = f.pengawas || f.rata_rata_aj || f.mesin_ozon || f.peringatan_awal || f.note || f.kondisi_cat || f.kondisi_awning || f.kondisi_vinyl || f.kondisi_stiker_kaca;
            if (hasPeringatan) {
                var peringatanHtml = '';
                if (f.pengawas) peringatanHtml += '<div class="whitespace-pre-wrap break-words">' + esc(f.pengawas) + '</div>';
                if (f.rata_rata_aj) peringatanHtml += '<p class="my-0">Rerata AJ \u00B1 ' + esc(f.rata_rata_aj) + ' gln/hr</p>';
                if (f.tds) {
                    var tdsDisplay = esc(f.tds).replace('/', ' ppm/');
                    if (f.tds.indexOf('/') !== -1) tdsDisplay += '\u00B0C';
                    peringatanHtml += '<p class="my-0">TDS: ' + tdsDisplay + '</p>';
                }
                if (f.mesin_ozon) peringatanHtml += '<p class="my-0">MO: ' + esc(f.mesin_ozon) + '</p>';
                if (f.peringatan_awal) peringatanHtml += '<div class="mt-4 mb-0 whitespace-pre-wrap break-words">' + esc(f.peringatan_awal) + '</div>';
                if (f.note) peringatanHtml += '<p class="mt-4 mb-0">Note:</p><div class="my-0 whitespace-pre-wrap break-words">' + esc(f.note) + '</div>';
                if (f.kondisi_cat || f.kondisi_awning || f.kondisi_vinyl || f.kondisi_stiker_kaca) {
                    peringatanHtml += '<p class="mt-4 mb-0">Checklist tampilan gerai:</p>';
                    peringatanHtml += '<p class="my-0">Kondisi cat: ' + esc(f.kondisi_cat || 'Baik') + '</p>';
                    peringatanHtml += '<p class="my-0">Kondisi awning: ' + esc(f.kondisi_awning || 'Baik') + '</p>';
                    peringatanHtml += '<p class="my-0">Kondisi vinyl reklame dinding/jalan: ' + esc(f.kondisi_vinyl || 'Baik') + '</p>';
                    peringatanHtml += '<p class="my-0">Kondisi stiker kaca: ' + esc(f.kondisi_stiker_kaca || 'Baik') + '</p>';
                }
                html += '<div><p class="text-xs font-medium text-gray-500 mb-1">Peringatan Awal:</p><div class="text-sm text-gray-800">' + peringatanHtml + '</div></div>';
            }
            var penjelasan = Object.values(f.penjelasan_isi || {});
            var hasPenjelasan = penjelasan.some(function (t) { return t && t.trim(); });
            if (hasPenjelasan) {
                var penjelasanHtml = '';
                penjelasan.forEach(function (t, i) {
                    if (t.trim()) penjelasanHtml += '<p class="text-sm text-gray-800">' + (i + 1) + '. ' + esc(t) + '</p>';
                });
                html += '<div><p class="text-xs font-medium text-gray-500 mb-1">Penjelasan Formulir 2</p>' + penjelasanHtml + '</div>';
            }
            var penjelasan3 = f.penjelasan_isi_3 || {};
            var hasPenjelasan3 = Object.values(penjelasan3).some(function (t) { return t && t.trim(); });
            if (hasPenjelasan3) {
                var penjelasan3Html = '';
                var idx = 1;
                Object.keys(penjelasan3).forEach(function (key) {
                    if (penjelasan3[key] && penjelasan3[key].trim()) {
                        penjelasan3Html += '<p class="text-sm text-gray-800">' + (idx++) + '. ' + esc(penjelasan3[key]) + '</p>';
                    }
                });
                html += '<div><p class="text-xs font-medium text-gray-500 mb-1">Penjelasan Formulir 3</p>' + penjelasan3Html + '</div>';
            }
        }
        document.getElementById('temuanContent').innerHTML = html;
        window.MARS.openModal('temuanModal');
    }

    window.closeTemuanModal = function () {
        window.MARS.closeModal('temuanModal');
    };

    window.sendWa = function () {
        var number = document.getElementById('waNumber').value.trim().replace(/[^0-9]/g, '');
        if (number.length < 8) {
            document.getElementById('waError').classList.remove('hidden');
            return;
        }
        if (number.charAt(0) === '0') number = '62' + number.substring(1);
        document.getElementById('waError').classList.add('hidden');
        window.closeTemuanModal();
        var text = getWaTemplate();
        text = text.replace(/\{kode_gerai\}/g, currentGeraiData.kode_gerai)
            .replace(/\{nama_gerai\}/g, currentGeraiData.nama_gerai)
            .replace(/\{franchisee\}/g, currentGeraiData.franchisee)
            .replace(/\{grade\}/g, currentGeraiData.grade)
            .replace(/\{nilai\}/g, currentGeraiData.nilai)
            .replace(/\{periode\}/g, selectedPeriod);
        window.open('https://wa.me/' + number + '?text=' + encodeURIComponent(text), '_blank');
        if (currentReportId) {
            var targetId = currentReportId;
            var xhr = new XMLHttpRequest();
            xhr.open('POST', '/gerai-pendampingan/' + targetId + '/mark-sent');
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.setRequestHeader('X-CSRF-TOKEN', window.MARS.csrfToken());
            xhr.onload = function () {
                if (xhr.status === 200) {
                    var label = document.querySelector('span[data-report-id="' + targetId + '"]');
                    if (label) {
                        label.textContent = 'Selesai';
                        label.className = 'wa-status cursor-pointer inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700';
                        applyPendampinganFilters();
                    }
                }
            };
            xhr.send();
        }
    };

    window.openCustomMessageModal = function () {
        document.getElementById('customMessageInput').value = getWaTemplate();
        window.MARS.openModal('customMessageModal');
    };

    window.closeCustomMessageModal = function () {
        window.MARS.closeModal('customMessageModal');
    };

    window.saveCustomMessage = function () {
        saveTemplateToServer(document.getElementById('customMessageInput').value, function (ok) {
            window.closeCustomMessageModal();
            try {
                Swal.fire({ toast: true, position: 'top', icon: ok ? 'success' : 'error', title: ok ? 'Template pesan WA tersimpan.' : 'Gagal menyimpan template.', showConfirmButton: false, timer: 3000, timerProgressBar: true });
            } catch (_) {}
        });
    };

    function toggleWaSent(reportId, el) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '/gerai-pendampingan/' + reportId + '/mark-sent');
        xhr.setRequestHeader('Content-Type', 'application/json');
        xhr.setRequestHeader('X-CSRF-TOKEN', window.MARS.csrfToken());
        xhr.onload = function () {
            if (xhr.status === 200) {
                var res = JSON.parse(xhr.responseText);
                el.textContent = res.sent ? 'Selesai' : 'Belum';
                el.className = 'wa-status cursor-pointer inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ' +
                    (res.sent ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500');
                applyPendampinganFilters();
            }
        };
        xhr.send();
    }
})();
