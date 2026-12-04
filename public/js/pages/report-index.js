(() => {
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

    let bulkExportPreviewTimer = null;
    let bulkExportPollToken = 0;
    let bulkExportCurrent = null;

    function bulkExportSleep(ms) {
        return new Promise((resolve) => setTimeout(resolve, ms));
    }

    function bulkExportModal() {
        return document.getElementById('modalBulkExportProgress');
    }

    function bulkExportFloat() {
        return document.getElementById('bulkExportFloat');
    }

    async function previewBulkExport(form) {
        const status = form.querySelector('[data-export-count]');
        const from = form.elements.date_from;
        const to = form.elements.date_to;
        if (from && to && ((from.value && !to.value) || (!from.value && to.value))) {
            status.className = 'mb-4 text-xs text-amber-600';
            status.textContent = 'Lengkapi tanggal Dari dan Sampai.';
            return null;
        }
        if (form.querySelector('[required]:invalid')) {
            status.className = 'mb-4 text-xs text-gray-500';
            status.textContent = 'Pilih periode atau bulan untuk melihat jumlah laporan.';
            return null;
        }

        status.className = 'mb-4 text-xs text-gray-500';
        status.textContent = 'Menghitung laporan...';

        try {
            const params = new URLSearchParams(new FormData(form));
            const response = await fetch(`/report/export-count?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('count_failed');

            const data = await response.json();
            const count = Number(data.count || 0);
            const limit = Number((data.limits || {})[form.dataset.format] || 0);
            form.dataset.reportCount = String(count);
            status.className = count > 0 && (!limit || count <= limit)
                ? 'mb-4 text-xs font-medium text-blue-600'
                : 'mb-4 text-xs font-medium text-red-600';
            status.textContent = `${count.toLocaleString('id-ID')} laporan akan diexport.${
                limit && count > limit ? ` Maksimal ${limit.toLocaleString('id-ID')}; persempit tanggal.` : ''
            }`;
            return count;
        } catch (error) {
            status.className = 'mb-4 text-xs text-red-600';
            status.textContent = 'Jumlah laporan gagal diperiksa. Coba lagi.';
            return null;
        }
    }

    window.openBulkExportModal = function (id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('hidden');
        previewBulkExport(modal.querySelector('form'));
    };

    window.scheduleBulkExportPreview = function (form) {
        clearTimeout(bulkExportPreviewTimer);
        bulkExportPreviewTimer = setTimeout(() => previewBulkExport(form), 250);
    };

    function openBulkExportProgress(meta) {
        bulkExportCurrent = meta;
        const modal = bulkExportModal();
        document.getElementById('expProgTitle').textContent = `Menyiapkan Export ${meta.format.toUpperCase()}...`;
        document.getElementById('expProgSub').textContent = meta.label;
        document.getElementById('expProgSpinner').classList.remove('hidden');
        document.getElementById('expProgBar').style.width = '0%';
        document.getElementById('expProgBar').className = 'h-2.5 rounded-full transition-all bg-blue-600';
        document.getElementById('expProgText').textContent = `0/${meta.total.toLocaleString('id-ID')} laporan`;
        document.getElementById('expProgDoneActions').classList.add('hidden');
        document.getElementById('expProgProcessingActions').classList.remove('hidden');
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        bulkExportFloat().classList.add('hidden');
    }

    function updateBulkExportProgress(done, total, phase, converted = 0, convertedTotal = 0) {
        const floatBtn = bulkExportFloat();
        if (phase === 'converting') {
            const pdfTotal = convertedTotal > 0 ? convertedTotal : total;
            const pdfPct = pdfTotal > 0 ? Math.min(100, Math.round((converted / pdfTotal) * 100)) : 0;
            document.getElementById('expProgBar').style.width = `${pdfPct}%`;
            document.getElementById('expProgTitle').textContent = 'Mengonversi ke PDF...';
            document.getElementById('expProgText').textContent = convertedTotal > 0
                ? `Konversi PDF: ${converted.toLocaleString('id-ID')}/${convertedTotal.toLocaleString('id-ID')} laporan (${pdfPct}%)`
                : `${done.toLocaleString('id-ID')} laporan disiapkan. Konversi PDF sedang berjalan.`;
            floatBtn.querySelector('[data-float-text]').textContent = convertedTotal > 0
                ? `Konversi PDF ${converted}/${convertedTotal}`
                : `Konversi PDF ${done}/${total}`;
            return;
        }
        if (phase === 'zipping') {
            document.getElementById('expProgBar').style.width = '100%';
            document.getElementById('expProgTitle').textContent = 'Membuat file ZIP...';
            document.getElementById('expProgText').textContent = 'PDF selesai dikonversi. Menyusun file download.';
            floatBtn.querySelector('[data-float-text]').textContent = 'Menyusun ZIP...';
            return;
        }
        const pct = total > 0 ? Math.min(100, Math.round((done / total) * 100)) : 0;
        document.getElementById('expProgBar').style.width = `${pct}%`;
        document.getElementById('expProgText').textContent = `${done.toLocaleString('id-ID')}/${total.toLocaleString('id-ID')} laporan (${pct}%)`;
        floatBtn.querySelector('[data-float-text]').textContent = `Export ${bulkExportCurrent ? bulkExportCurrent.format.toUpperCase() : ''} ${done}/${total}`;
    }

    function triggerDownload(url) {
        const a = document.createElement('a');
        a.href = url;
        document.body.appendChild(a);
        a.click();
        a.remove();
    }

    function finishBulkExportProgress(state, data) {
        const modal = bulkExportModal();
        const floatBtn = bulkExportFloat();
        document.getElementById('expProgSpinner').classList.add('hidden');
        if (state === 'completed') {
            bulkExportCurrent.downloadUrl = data.download_url;
            bulkExportCurrent.filename = data.filename;
            document.getElementById('expProgDownload').classList.remove('hidden');
            document.getElementById('expProgTitle').textContent = 'Export Selesai';
            document.getElementById('expProgBar').style.width = '100%';
            document.getElementById('expProgBar').className = 'h-2.5 rounded-full transition-all bg-green-500';
            document.getElementById('expProgText').textContent = `${Number(data.total || 0).toLocaleString('id-ID')} laporan. Mengunduh...`;
            document.getElementById('expProgProcessingActions').classList.add('hidden');
            document.getElementById('expProgDoneActions').classList.remove('hidden');
            triggerDownload(data.download_url);
            floatBtn.classList.add('hidden');
        } else {
            document.getElementById('expProgTitle').textContent = 'Export Gagal';
            document.getElementById('expProgBar').className = 'h-2.5 rounded-full transition-all bg-red-500';
            document.getElementById('expProgText').textContent = data.error || 'Export gagal diproses. Silakan coba lagi.';
            document.getElementById('expProgProcessingActions').classList.add('hidden');
            document.getElementById('expProgDoneActions').classList.remove('hidden');
            document.getElementById('expProgDownload').classList.add('hidden');
            floatBtn.classList.add('hidden');
        }
        if (modal.classList.contains('hidden')) {
            if (state === 'completed') {
                floatBtn.querySelector('[data-float-text]').textContent = 'Export selesai — klik untuk unduh ulang';
                floatBtn.classList.remove('hidden');
            } else {
                showAlert(data.error || 'Export gagal diproses. Silakan coba lagi.');
            }
        }
    }

    window.redownloadBulkExport = function () {
        if (bulkExportCurrent && bulkExportCurrent.downloadUrl) {
            triggerDownload(bulkExportCurrent.downloadUrl);
        }
    };

    window.closeBulkExportProgress = function () {
        if (bulkExportCurrent && !bulkExportCurrent.finished) return;
        const modal = bulkExportModal();
        if (modal) modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    window.reopenBulkExportProgress = function () {
        if (!bulkExportCurrent) return;
        if (bulkExportCurrent.finished && bulkExportCurrent.downloadUrl) {
            triggerDownload(bulkExportCurrent.downloadUrl);
            bulkExportFloat().classList.add('hidden');
            return;
        }
        bulkExportModal().classList.remove('hidden');
        bulkExportFloat().classList.add('hidden');
    };

    const TRANSIENT_POLL_STATUSES = new Set([408, 425, 429, 500, 502, 503, 504, 520, 521, 522, 523, 524]);
    let bulkExportSubmitting = false;

    async function pollBulkExport(exportId, total) {
        const token = ++bulkExportPollToken;
        const deadline = Date.now() + 120 * 60 * 1000;
        const maxConsecutiveErrors = 30;
        let consecutiveErrors = 0;
        let nextDelayMs = 2500;

        while (Date.now() < deadline) {
            await bulkExportSleep(nextDelayMs);
            if (token !== bulkExportPollToken) return;
            nextDelayMs = 2500;

            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 15000);
            let stRes;
            try {
                stRes = await fetch(`/report/export-jobs/${encodeURIComponent(exportId)}/status`, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                    signal: controller.signal,
                });
            } catch (error) {
                consecutiveErrors += 1;
                if (consecutiveErrors > maxConsecutiveErrors) {
                    throw new Error('Koneksi ke server terputus terlalu lama. Proses di server mungkin masih berjalan; silakan cek kembali nanti.');
                }
                nextDelayMs = Math.min(6000, 2500 + consecutiveErrors * 300);
                document.getElementById('expProgText').textContent = `Koneksi status terputus, mencoba kembali (${consecutiveErrors}/${maxConsecutiveErrors})...`;
                continue;
            } finally {
                clearTimeout(timeout);
            }

            if (stRes.status === 401 || stRes.status === 419) {
                throw new Error('Sesi login berakhir. Muat ulang halaman lalu login kembali.');
            }
            if (stRes.status === 429) {
                const retryAfter = Number(stRes.headers.get('Retry-After') || 0);
                nextDelayMs = retryAfter > 0 ? Math.min(60000, Math.max(3000, retryAfter * 1000)) : 5000;
                document.getElementById('expProgText').textContent = 'Menunggu jeda batas permintaan status, melanjutkan otomatis...';
                continue;
            }
            if (TRANSIENT_POLL_STATUSES.has(stRes.status)) {
                consecutiveErrors += 1;
                if (consecutiveErrors > maxConsecutiveErrors) {
                    throw new Error(`Server sementara sibuk (HTTP ${stRes.status}). Proses di server mungkin masih berjalan; silakan cek kembali nanti.`);
                }
                nextDelayMs = Math.min(6000, 2500 + consecutiveErrors * 300);
                document.getElementById('expProgText').textContent = `Koneksi status sementara terganggu (HTTP ${stRes.status}), mencoba kembali...`;
                continue;
            }
            if (!stRes.ok) {
                const statusError = await stRes.json().catch(() => ({}));
                throw new Error(statusError.message || `Gagal memeriksa status export (HTTP ${stRes.status}).`);
            }

            let st;
            try {
                st = await stRes.json();
            } catch (parseError) {
                consecutiveErrors += 1;
                if (consecutiveErrors > maxConsecutiveErrors) {
                    throw new Error('Respons status dari server tidak valid. Silakan coba lagi.');
                }
                nextDelayMs = Math.min(6000, 2500 + consecutiveErrors * 300);
                document.getElementById('expProgText').textContent = 'Respons status terganggu, mencoba kembali...';
                continue;
            }

            consecutiveErrors = 0;

            if (st.status === 'completed') {
                bulkExportCurrent.finished = true;
                finishBulkExportProgress('completed', st);
                return;
            }
            if (st.status === 'failed') {
                bulkExportCurrent.finished = true;
                finishBulkExportProgress('failed', st);
                return;
            }
            updateBulkExportProgress(
                Number(st.done || 0),
                Number(st.total || total),
                st.phase || 'processing',
                Number(st.converted || 0),
                Number(st.converted_total || 0),
            );
        }

        bulkExportCurrent.finished = true;
        finishBulkExportProgress('failed', { error: 'Export masih diproses di server. Buka halaman ini lagi beberapa saat — file akan tersedia otomatis tanpa perlu mengulang.' });
    }

    window.submitBulkExport = async function (event, form) {
        event.preventDefault();
        if (bulkExportSubmitting) return;
        bulkExportSubmitting = true;

        const format = form.dataset.format;
        const labelParts = [];
        if (form.elements.type) labelParts.push(form.elements.type.value);
        if (form.elements.periode_label) labelParts.push(form.elements.periode_label.value);
        if (form.elements.month) labelParts.push(form.elements.month.value);

        const parentModal = form.closest('[id^=modal]');
        if (parentModal) parentModal.classList.add('hidden');
        openBulkExportProgress({
            exportId: null,
            format,
            total: Number(form.dataset.reportCount || 0),
            label: labelParts.join(' • '),
            finished: false,
            downloadUrl: null,
        });

        try {
            const count = await previewBulkExport(form);
            if (!count) throw new Error('Tidak ada laporan yang dapat diexport.');

            const warningLimit = format === 'pdf' ? 100 : 250;
            if (count > warningLimit) {
                throw new Error(`Jumlah laporan melebihi batas ${warningLimit.toLocaleString('id-ID')}. Persempit rentang tanggal terlebih dahulu.`);
            }

            bulkExportCurrent.total = count;
            updateBulkExportProgress(0, count);
            const body = new URLSearchParams(new FormData(form));
            body.append('format', format);
            const res = await fetch('/report/export-jobs', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': window.MARS.csrfToken(),
                },
                body: body.toString(),
            });
            if (!res.ok) {
                if (res.status === 429) {
                    const retryAfter = Math.max(1, Number(res.headers.get('Retry-After') || 60));
                    throw new Error(`Terlalu banyak permintaan export dalam 1 menit. Tunggu ${retryAfter} detik lalu coba lagi.`);
                }
                const errData = await res.json().catch(() => ({}));
                throw new Error(errData.message || 'Gagal membuat antrean export.');
            }
            const job = await res.json();
            bulkExportCurrent.exportId = job.export_id;
            bulkExportCurrent.total = Number(job.total || count);
            bulkExportSubmitting = false;
            await pollBulkExport(job.export_id, Number(job.total || count));
        } catch (error) {
            if (bulkExportCurrent) {
                bulkExportCurrent.finished = true;
                finishBulkExportProgress('failed', { error: error.message });
            } else {
                showAlert(error.message);
            }
        } finally {
            bulkExportSubmitting = false;
        }
    };

    const suggestEl = document.getElementById('reportSuggestData');
    const suggestData = suggestEl ? JSON.parse(suggestEl.textContent || '[]') : [];
    const searchInput = document.getElementById('searchLaporan');
    const pageConfig = document.getElementById('reportPageConfig');

    function goToLaporanSearch(q) {
        const trimmed = (q || '').trim();
        const url = new URL(window.location.href);
        if (trimmed) {
            url.searchParams.set('search', trimmed);
        } else {
            url.searchParams.delete('search');
        }
        window.location.href = url.toString();
    }

    window.suggestLaporan = function (q) {
        const query = (q || '').toLowerCase();
        const list = document.getElementById('laporanSuggest');
        if (!list || !searchInput) return;
        list.innerHTML = '';
        if (!query) {
            list.classList.add('hidden');
            return;
        }
        const matches = suggestData.filter((item) => item.search.toLowerCase().includes(query)).slice(0, 8);
        if (matches.length === 0) {
            list.classList.add('hidden');
            return;
        }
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
                searchInput.value = item.primary;
                list.classList.add('hidden');
                goToLaporanSearch(item.primary);
            });
            list.appendChild(li);
        });
        const btn = searchInput.parentElement.querySelector('button');
        positionSuggest(btn, 'laporanSuggest');
        list.classList.remove('hidden');
    };

    if (searchInput) {
        if (pageConfig && pageConfig.dataset.search) {
            searchInput.value = pageConfig.dataset.search;
        }
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('laporanSuggest').classList.add('hidden');
                goToLaporanSearch(this.value);
            }
        });
        searchInput.addEventListener('blur', () => {
            setTimeout(() => document.getElementById('laporanSuggest')?.classList.add('hidden'), 200);
        });
    }

    let pdfReportId = null;
    const romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    function buildDefaultNomor() {
        const now = new Date();
        const tail = `${romanMonths[now.getMonth()]}.${now.getFullYear()}`;
        const saved = localStorage.getItem('mars_nomor_last');
        if (saved) {
            const m = saved.match(/^(.*?)([IVXLCDM]+\.\d{4})$/);
            return m ? m[1] + tail : saved;
        }
        return `320/OPR/BSA/${tail}`;
    }

    window.showPdfModal = function (id, btn) {
        pdfReportId = id;
        const data = btn ? btn.dataset : {};
        document.getElementById('pdfNomor').value = buildDefaultNomor();
        document.getElementById('pdfAlamat').value = data.alamat || '';
        document.getElementById('pdfKota').value = data.kota || '';
        document.getElementById('pdfFranchisee').value = data.franchisee || '';
        document.getElementById('pdfModal').classList.remove('hidden');
    };

    window.closePdfModal = function () {
        document.getElementById('pdfModal')?.classList.add('hidden');
    };

    window.downloadPdf = function () {
        window.closePdfModal();
        if (!pdfReportId) return;
        const params = new URLSearchParams();
        params.set('nomor', document.getElementById('pdfNomor').value.trim());
        params.set('alamat', document.getElementById('pdfAlamat').value.trim());
        params.set('kota', document.getElementById('pdfKota').value.trim());
        params.set('franchisee', document.getElementById('pdfFranchisee').value.trim());
        window.open(`/pra-monitoring/${pdfReportId}/pdf?excel=1&${params.toString()}`, '_blank');
    };

    window.downloadPdfNoCover = function () {
        window.closePdfModal();
        if (!pdfReportId) return;
        window.open(`/pra-monitoring/${pdfReportId}/pdf?excel=1&no_cover=1`, '_blank');
    };

    const pdfNomor = document.getElementById('pdfNomor');
    if (pdfNomor) {
        pdfNomor.addEventListener('input', function () {
            localStorage.setItem('mars_nomor_last', this.value);
        });
    }
})();
