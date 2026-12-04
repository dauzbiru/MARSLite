(() => {
    const dataEl = document.getElementById('dashboardChartData');
    if (!dataEl) return;

    const payload = JSON.parse(dataEl.textContent || '{}');
    let chart = null;
    let lastChartLabels = [];
    let lastChartData = [];
    let chartMobileMode = window.matchMedia('(max-width: 767px)').matches;

    function buildChart(labels, data) {
        const canvas = document.getElementById('gradeChart');
        const loading = document.getElementById('chartLoading');
        if (!canvas || !loading) return;

        canvas.classList.remove('hidden');
        loading.classList.add('hidden');

        const ctx = canvas.getContext('2d');
        if (chart) {
            chart.destroy();
        }

        lastChartLabels = labels;
        lastChartData = data;
        chartMobileMode = window.matchMedia('(max-width: 767px)').matches;

        chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    { label: 'A', data: data.map((d) => d.A), backgroundColor: '#22c55e', borderRadius: 4 },
                    { label: 'B', data: data.map((d) => d.B), backgroundColor: '#3b82f6', borderRadius: 4 },
                    { label: 'C', data: data.map((d) => d.C), backgroundColor: '#eab308', borderRadius: 4 },
                    { label: 'D', data: data.map((d) => d.D), backgroundColor: '#f97316', borderRadius: 4 },
                    { label: 'E', data: data.map((d) => d.E), backgroundColor: '#ef4444', borderRadius: 4 },
                ],
            },
            options: {
                indexAxis: chartMobileMode ? 'y' : 'x',
                responsive: true,
                maintainAspectRatio: false,
                clip: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: chartMobileMode ? 12 : 20,
                            usePointStyle: true,
                            pointStyleWidth: chartMobileMode ? 10 : 14,
                            font: { size: chartMobileMode ? 10 : 12 },
                        },
                    },
                    datalabels: {
                        anchor: 'end',
                        align: 'end',
                        offset: chartMobileMode ? 1 : 2,
                        clamp: true,
                        color: '#374151',
                        font: { weight: 'bold', size: chartMobileMode ? 10 : 11 },
                        formatter: (value) => (value > 0 ? value : ''),
                    },
                },
                scales: {
                    x: chartMobileMode ? {
                        beginAtZero: true,
                        grace: '12%',
                        grid: { color: '#E5E7EB' },
                        ticks: { precision: 0, maxTicksLimit: 5, font: { size: 10 } },
                    } : { grid: { display: false } },
                    y: chartMobileMode ? {
                        grid: { display: false },
                        ticks: { autoSkip: false, font: { size: 10 } },
                    } : {
                        beginAtZero: true,
                        grace: '10%',
                        ticks: { precision: 0, maxTicksLimit: 15 },
                    },
                },
            },
            plugins: [ChartDataLabels],
        });
    }

    window.loadChart = function (period) {
        fetch(`/dashboard/chart-data?period=${encodeURIComponent(period)}`)
            .then((r) => r.json())
            .then((res) => {
                buildChart(res.labels, res.data);
            })
            .catch((err) => {
                console.error('Gagal memuat chart:', err);
            });
    };

    buildChart(payload.labels || [], payload.data || []);

    let chartResizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(chartResizeTimer);
        chartResizeTimer = setTimeout(() => {
            const mobile = window.matchMedia('(max-width: 767px)').matches;
            if (mobile !== chartMobileMode) {
                buildChart(lastChartLabels, lastChartData);
            }
        }, 150);
    });
})();
