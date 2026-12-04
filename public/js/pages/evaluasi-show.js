(function () {
    var dataEl = document.getElementById('evaluasiShowData');
    var pageData = {};
    if (dataEl) {
        try {
            pageData = JSON.parse(dataEl.textContent || '{}');
        } catch (_) {
            pageData = {};
        }
    }

    window.autoGrow = function (el) {
        var y = window.scrollY || window.pageYOffset || 0;
        el.style.height = '';
        el.style.height = el.scrollHeight + 'px';
        if ((window.scrollY || window.pageYOffset || 0) !== y) {
            window.scrollTo(0, y);
        }
    };

    window.history.replaceState(null, '', window.location.href);
    window.addEventListener('popstate', function () {
        window.location.href = '/evaluasi';
    });

    if (pageData.isDraft) {
        var kodeGerai = pageData.kodeGerai || '';
        var lastGrade = pageData.lastReportGrade || 'B';
        var gradeLabel = { A: 'Sangat Baik', B: 'Baik', C: 'Cukup', D: 'Kurang Baik', E: 'Tidak Baik' }[lastGrade] || 'Baik';
        var pimpinanText = ['C', 'D', 'E'].includes(lastGrade)
            ? 'Pimpinan Gerai belum mampu menerapkan & mengarahkan dengan baik standar pelayanan pelanggan kepada karyawan sesuai standar PSSO.'
            : 'Pimpinan Gerai mampu menerapkan & mengarahkan dengan baik standar pelayanan pelanggan kepada karyawan sesuai standar PSSO.';
        var catatanTemplate = '1. Kinerja operasional serta pemahaman untuk Pengawas & Karyawan ' + gradeLabel + '.\n2. Kebersihan di halaman gerai serta kelengkapan teknis di gerai ' + gradeLabel + '.\n3. ' + pimpinanText;

        var lastReportType = pageData.lastReportType;
        var belowAvgCount = pageData.belowAverageCount || 0;
        var lastReportMonth = pageData.lastReportMonth;
        var periodeLabel1 = lastReportType === 're-monitoring'
            ? 'Re-Monitoring ' + (lastReportMonth || 'terbaru')
            : 'monitoring periode terbaru';
        var lastNilai = pageData.lastNilai;
        var diAtasStandar = lastNilai === null || lastNilai === undefined || Math.round(Number(lastNilai)) >= 975;
        var poin1 = '1. Poin kinerja di gerai ' + kodeGerai + ' berada ' + (diAtasStandar ? 'di atas' : 'di bawah') + ' Standar Kinerja pada ' + periodeLabel1 + ' dan ' + (belowAvgCount > 0
            ? 'pernah ' + belowAvgCount + 'x berada di bawah Standar Kinerja pada monitoring periode sebelumnya.'
            : 'belum pernah berada di bawah Standar Kinerja pada monitoring periode sebelumnya.');
        var posisiText = ['C', 'D', 'E'].includes(lastGrade)
            ? '2. Gerai ' + kodeGerai + ' belum mampu menempatkan posisi kinerja gerainya untuk berada di atas Standar Kinerja monitoring semua gerai BIRU.'
            : '2. Gerai ' + kodeGerai + ' mampu menempatkan posisi kinerja gerainya untuk berada di atas Standar Kinerja monitoring semua gerai BIRU.';
        var keteranganTemplate = poin1 + '\n' + posisiText + '\n3. Gerai ' + kodeGerai + ' masuk dalam Grade ' + (lastGrade || 'B') + ' dengan kategori ' + gradeLabel + '.';

        var catatanEl = document.getElementById('catatan');
        var keteranganEl = document.getElementById('keterangan');

        if (catatanEl) {
            if (!catatanEl.value.trim()) {
                catatanEl.value = catatanTemplate;
            }
            catatanEl.style.height = '';
            catatanEl.style.height = catatanEl.scrollHeight + 'px';
        }

        if (keteranganEl) {
            if (!keteranganEl.value.trim()) {
                keteranganEl.value = keteranganTemplate;
            }
            keteranganEl.style.height = '';
            keteranganEl.style.height = keteranganEl.scrollHeight + 'px';
        }

        window.submitEvaluasi = function () {
            var f = document.getElementById('assessment-form');
            if (!f) return;
            var formData = new FormData(f);
            formData.append('_token', window.MARS.csrfToken());

            fetch('/' + pageData.prefix + '/' + pageData.reportId + '/submit', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function () {
                window.location.reload();
            });
        };

        var autoSaveTimer = null;
        document.querySelectorAll('#assessment-form textarea').forEach(function (el) {
            el.addEventListener('input', function () {
                clearTimeout(autoSaveTimer);
                autoSaveTimer = setTimeout(function () {
                    var f = document.getElementById('assessment-form');
                    if (!f) return;
                    var fd = new FormData(f);
                    fd.append('_token', window.MARS.csrfToken());
                    fetch('/' + pageData.prefix + '/' + pageData.reportId, {
                        method: 'PUT',
                        body: fd,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                }, 1000);
            });
        });
    }

    var fabToggle = document.getElementById('fabToggle');
    var fabActions = document.getElementById('fabActions');
    var fabIcon = document.getElementById('fabIcon');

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

    window.toggleEditEvaluasi = function () {
        var view = document.getElementById('evaluasiView');
        var edit = document.getElementById('evaluasiEdit');
        var btn = document.getElementById('editEvaluasiBtn');
        if (!view || !edit || !btn) return;
        if (edit.classList.contains('hidden')) {
            view.classList.add('hidden');
            edit.classList.remove('hidden');
            btn.textContent = '';
            edit.querySelectorAll('textarea').forEach(function (t) {
                t.style.height = '';
                t.style.height = t.scrollHeight + 'px';
            });
        } else {
            view.classList.remove('hidden');
            edit.classList.add('hidden');
            btn.textContent = 'Edit';
        }
    };

    window.saveEvaluasi = function () {
        var f = document.getElementById('editEvaluasiForm');
        if (!f) return;
        var fd = new FormData(f);
        fd.set('_method', 'PUT');
        fd.set('_token', window.MARS.csrfToken());
        fetch('/' + pageData.prefix + '/' + pageData.reportId, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(function (r) {
            if (!r.ok) {
                return r.text().then(function (t) {
                    console.error('save evaluasi gagal', r.status, t);
                    showAlert('Gagal menyimpan perubahan (' + r.status + ').');
                });
            }
            window.location.reload();
        }).catch(function (e) {
            console.error(e);
            showAlert('Gagal menyimpan perubahan.');
        });
    };
})();
