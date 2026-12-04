(() => {
    const dataEl = document.getElementById('evaluasiAssessmentData');
    if (!dataEl) return;

    const cfg = JSON.parse(dataEl.textContent || '{}');
    const csrfToken = window.MARS ? window.MARS.csrfToken() : (cfg.csrfToken || '');

    window.autoGrow = function (el) {
        const focused = document.activeElement === el;
        el.style.height = '';
        el.style.height = `${el.scrollHeight}px`;
        if (focused) {
            el.scrollIntoView({ block: 'nearest' });
        }
    };

    const gradeLabel = { A: 'Sangat Baik', B: 'Baik', C: 'Cukup', D: 'Kurang Baik', E: 'Tidak Baik' }[cfg.lastGrade] || 'Baik';
    const pimpinanText = ['C', 'D', 'E'].includes(cfg.lastGrade)
        ? 'Pimpinan Gerai belum mampu menerapkan & mengarahkan dengan baik standar pelayanan pelanggan kepada karyawan sesuai standar PSSO.'
        : 'Pimpinan Gerai mampu menerapkan & mengarahkan dengan baik standar pelayanan pelanggan kepada karyawan sesuai standar PSSO.';
    const catatanTemplate = `1. Kinerja operasional serta pemahaman untuk Pengawas & Karyawan ${gradeLabel}.\n2. Kebersihan di halaman gerai serta kelengkapan teknis di gerai ${gradeLabel}.\n3. ${pimpinanText}`;

    const periodeLabel1 = cfg.lastReportType === 're-monitoring'
        ? `Re-Monitoring ${cfg.lastReportMonth || 'terbaru'}`
        : 'monitoring periode terbaru';
    const diAtasStandar = cfg.lastNilai === null || cfg.lastNilai === undefined || Math.round(Number(cfg.lastNilai)) >= 975;
    const poin1 = `1. Poin kinerja di gerai ${cfg.kodeGerai} berada ${diAtasStandar ? 'di atas' : 'di bawah'} Standar Kinerja pada ${periodeLabel1} dan ${
        cfg.belowAvgCount > 0
            ? `pernah ${cfg.belowAvgCount}x berada di bawah Standar Kinerja pada monitoring periode sebelumnya.`
            : 'belum pernah berada di bawah Standar Kinerja pada monitoring periode sebelumnya.'
    }`;
    const posisiText = ['C', 'D', 'E'].includes(cfg.lastGrade)
        ? `2. Gerai ${cfg.kodeGerai} belum mampu menempatkan posisi kinerja gerainya untuk berada di atas Standar Kinerja monitoring semua gerai BIRU.`
        : `2. Gerai ${cfg.kodeGerai} mampu menempatkan posisi kinerja gerainya untuk berada di atas Standar Kinerja monitoring semua gerai BIRU.`;
    const keteranganTemplate = `${poin1}\n${posisiText}\n3. Gerai ${cfg.kodeGerai} masuk dalam Grade ${cfg.lastGrade || 'B'} dengan kategori ${gradeLabel}.`;

    const catatanEl = document.getElementById('catatan');
    const keteranganEl = document.getElementById('keterangan');

    if (catatanEl) {
        if (!catatanEl.value.trim()) catatanEl.value = catatanTemplate;
        catatanEl.style.height = '';
        catatanEl.style.height = `${catatanEl.scrollHeight}px`;
    }

    if (keteranganEl) {
        if (!keteranganEl.value.trim()) keteranganEl.value = keteranganTemplate;
        keteranganEl.style.height = '';
        keteranganEl.style.height = `${keteranganEl.scrollHeight}px`;
    }

    window.submitEvaluasi = function () {
        const f = document.getElementById('assessment-form');
        const formData = new FormData(f);
        formData.append('_token', csrfToken);

        fetch(`/${cfg.prefix}/${cfg.reportId}/submit`, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((r) => {
                if (!r.ok) throw new Error('Gagal menyimpan');
                window.location.replace(`/${cfg.prefix}/${cfg.reportId}`);
            })
            .catch((err) => {
                showAlert(`Terjadi kesalahan: ${err.message}`);
            });
    };

    let autoSaveTimer = null;
    document.querySelectorAll('#assessment-form textarea').forEach((el) => {
        el.addEventListener('input', () => {
            clearTimeout(autoSaveTimer);
            autoSaveTimer = setTimeout(() => {
                const fd = new FormData(document.getElementById('assessment-form'));
                fd.append('_token', csrfToken);
                fetch(`/${cfg.prefix}/${cfg.reportId}`, {
                    method: 'PUT',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                }).catch((err) => {
                    console.error('Auto-save gagal:', err);
                });
            }, 1000);
        });
    });

    window.history.replaceState(null, '', window.location.href);
    window.addEventListener('popstate', () => {
        window.location.href = cfg.backUrl;
    });
})();
