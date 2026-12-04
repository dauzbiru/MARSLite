(() => {
    window.toggleKmTip = function (btn) {
        const box = btn.closest('.km-tip');
        if (!box) return;
        const popup = box.querySelector('.km-tip-popup');
        if (!popup) return;
        const willOpen = popup.classList.contains('hidden');
        document.querySelectorAll('.km-tip-popup').forEach((el) => el.classList.add('hidden'));
        if (willOpen) popup.classList.remove('hidden');
    };

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.km-tip')) {
            document.querySelectorAll('.km-tip-popup').forEach((el) => el.classList.add('hidden'));
        }
    });

    const pendingBanner = document.getElementById('pendingDistanceBanner');
    if (pendingBanner && window.MARS && typeof window.MARS.fetchJson === 'function') {
        const calcUrl = pendingBanner.getAttribute('data-calculate-url');
        const periode = pendingBanner.getAttribute('data-periode');
        const petugas = pendingBanner.getAttribute('data-petugas');
        const countEl = document.getElementById('pendingDistanceCount');
        const textEl = document.getElementById('pendingDistanceText');

        const processNextBatch = (attempt) => {
            if (!calcUrl || attempt > 15) return;
            window.MARS.fetchJson(calcUrl, {
                method: 'POST',
                body: { periode: periode, petugas: petugas },
            })
                .then((res) => {
                    const remaining = res && typeof res.remaining === 'number' ? res.remaining : 0;
                    if (remaining <= 0) {
                        if (textEl) {
                            textEl.textContent = 'Perhitungan jarak selesai. Memuat ulang data terbaru...';
                        }
                        window.location.reload();
                        return;
                    }
                    if (countEl) countEl.textContent = String(remaining);
                    setTimeout(() => processNextBatch(attempt + 1), 600);
                })
                .catch(() => {
                    // Diamkan error jaringan sementara; user masih bisa refresh manual nanti
                });
        };

        setTimeout(() => processNextBatch(1), 500);
    }

    const dataEl = document.getElementById('employeeAnalyticsChartData');
    if (!dataEl) return;

    if (window.matchMedia('(hover: hover)').matches) {
        document.querySelectorAll('.km-tip').forEach((box) => {
            const popup = box.querySelector('.km-tip-popup');
            if (!popup) return;
            box.addEventListener('mouseenter', () => popup.classList.remove('hidden'));
            box.addEventListener('mouseleave', () => popup.classList.add('hidden'));
        });
    }

    const payload = JSON.parse(dataEl.textContent || '{}');
    const analyticsLabels = payload.labels || [];
    const shortLabels = analyticsLabels.map((label) => label.slice(0, 5).replace('-', '/'));
    const tooltipTitle = (items) => (items.length ? analyticsLabels[items[0].dataIndex] : '');
    const axisDefaults = {
        grid: { color: '#eef2f7', drawBorder: false },
        border: { display: false },
        ticks: { color: '#94a3b8', font: { size: 10 }, maxTicksLimit: 7 },
    };
    const legendDefaults = {
        position: 'bottom',
        labels: {
            usePointStyle: true,
            pointStyle: 'circle',
            boxWidth: 7,
            boxHeight: 7,
            padding: 18,
            color: '#64748b',
            font: { size: 11 },
        },
    };

    const visitCanvas = document.getElementById('visitChart');
    if (visitCanvas && typeof Chart !== 'undefined') {
        const visitGradient = visitCanvas.getContext('2d').createLinearGradient(0, 0, 0, 280);
        visitGradient.addColorStop(0, 'rgba(59, 130, 246, 0.32)');
        visitGradient.addColorStop(1, 'rgba(59, 130, 246, 0.01)');
        new Chart(visitCanvas, {
            type: 'line',
            data: {
                labels: shortLabels,
                datasets: [{
                    label: 'Kunjungan',
                    data: payload.reportCounts || [],
                    borderColor: '#2563eb',
                    backgroundColor: visitGradient,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.38,
                    pointRadius: 3,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#2563eb',
                    pointBorderWidth: 2,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: tooltipTitle,
                            label: (context) => `${context.parsed.y} laporan`,
                        },
                    },
                },
                scales: {
                    x: { ...axisDefaults, grid: { display: false } },
                    y: { ...axisDefaults, beginAtZero: true, ticks: { ...axisDefaults.ticks, precision: 0 } },
                },
            },
        });
    }

    const gradeCanvas = document.getElementById('gradeChart');
    if (gradeCanvas && typeof Chart !== 'undefined') {
        const gradeCenter = {
            id: 'gradeCenter',
            afterDraw(chart) {
                const { ctx, chartArea } = chart;
                if (!chartArea) return;
                ctx.save();
                ctx.textAlign = 'center';
                ctx.fillStyle = '#0f172a';
                ctx.font = '700 24px sans-serif';
                ctx.fillText(String(payload.gradeTotal || 0), (chartArea.left + chartArea.right) / 2, (chartArea.top + chartArea.bottom) / 2 + 2);
                ctx.fillStyle = '#94a3b8';
                ctx.font = '500 10px sans-serif';
                ctx.fillText('LAPORAN', (chartArea.left + chartArea.right) / 2, (chartArea.top + chartArea.bottom) / 2 + 20);
                ctx.restore();
            },
        };
        new Chart(gradeCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Grade A', 'Grade B', 'Grade C', 'Grade D', 'Grade E'],
                datasets: [{
                    data: payload.gradeValues || [],
                    backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#f97316', '#ef4444'],
                    borderColor: '#ffffff',
                    borderWidth: 4,
                    hoverOffset: 7,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: legendDefaults,
                    tooltip: { callbacks: { label: (context) => `${context.label}: ${context.parsed} laporan` } },
                },
            },
            plugins: [gradeCenter],
        });
    }

    const timeCanvas = document.getElementById('timeChart');
    if (timeCanvas && typeof Chart !== 'undefined') {
        new Chart(timeCanvas, {
            type: 'bar',
            data: {
                labels: shortLabels,
                datasets: [
                    { label: 'Di gerai', data: payload.onsiteMinutes || [], backgroundColor: '#3b82f6', borderRadius: 7, borderSkipped: false },
                    { label: 'Jeda/perjalanan', data: payload.transitionMinutes || [], backgroundColor: '#8b5cf6', borderRadius: 7, borderSkipped: false },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: legendDefaults,
                    tooltip: {
                        callbacks: {
                            title: tooltipTitle,
                            label: (context) => `${context.dataset.label}: ${Math.floor(context.parsed.y / 60)} jam ${context.parsed.y % 60} menit`,
                        },
                    },
                },
                scales: {
                    x: { ...axisDefaults, stacked: true, grid: { display: false } },
                    y: { ...axisDefaults, stacked: true, beginAtZero: true, ticks: { ...axisDefaults.ticks, callback: (value) => `${Math.round(value / 60)}j` } },
                },
            },
        });
    }

    const distanceCanvas = document.getElementById('distanceChart');
    if (distanceCanvas && typeof Chart !== 'undefined') {
        const distanceGradient = distanceCanvas.getContext('2d').createLinearGradient(0, 0, 0, 280);
        distanceGradient.addColorStop(0, '#34d399');
        distanceGradient.addColorStop(1, '#a7f3d0');
        new Chart(distanceCanvas, {
            type: 'bar',
            data: {
                labels: shortLabels,
                datasets: [{
                    label: 'Rute jalan',
                    data: payload.distanceKm || [],
                    backgroundColor: distanceGradient,
                    borderRadius: 8,
                    borderSkipped: false,
                    maxBarThickness: 24,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: tooltipTitle,
                            label: (context) => `${context.parsed.y.toLocaleString('id-ID')} km`,
                        },
                    },
                },
                scales: {
                    x: { ...axisDefaults, grid: { display: false } },
                    y: { ...axisDefaults, beginAtZero: true, ticks: { ...axisDefaults.ticks, callback: (value) => `${value} km` } },
                },
            },
        });
    }
})();
