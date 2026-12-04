(function () {
    function setBar(elId, pct) {
        var el = document.getElementById(elId);
        if (el) el.style.height = Math.round(pct) + '%';
    }

    var GRADE_COLORS = { A: '#22c55e', B: '#3b82f6', C: '#eab308', D: '#f97316', E: '#ef4444' };
    var PETUGAS_COLORS = ['#0ea5e9', '#f97316', '#8b5cf6', '#10b981'];
    var escHtml = function (s) {
        return window.MARS.escapeHtml(s);
    };

    function renderGradeList(elId, data) {
        var container = document.getElementById(elId);
        if (!container) return;
        container.innerHTML = '';
        ['A', 'B', 'C', 'D', 'E'].forEach(function (gd) {
            var c = data[gd] || 0;
            var col = document.createElement('div');
            col.className = 'flex flex-col items-center gap-1';
            col.innerHTML = '<span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-white text-xs font-bold" style="background:' + GRADE_COLORS[gd] + '">' + gd + '</span>' +
                '<span class="text-sm font-semibold text-gray-800">' + c.toLocaleString('id-ID') + '</span>';
            container.appendChild(col);
        });
    }

    function renderTopBottom(elPrefix, labels, rows, startRank, step) {
        ['0', '1', '2'].forEach(function (i) {
            var header = document.getElementById(elPrefix + 'Val' + i);
            if (header) header.textContent = labels[i] || '-';
        });
        var body = document.getElementById(elPrefix + 'GeraiBody');
        if (!body) return;
        body.innerHTML = '';
        rows.forEach(function (r, i) {
            var tr = document.createElement('tr');
            tr.className = 'hover:bg-gray-50';
            var cells = '<td class="py-2 pr-2 text-gray-400 font-medium">' + (step < 0 ? startRank - i : startRank + i) + '</td>' +
                '<td class="py-2 pr-2 font-medium text-gray-800 whitespace-nowrap">' + escHtml(r.kode) + '</td>' +
                '<td class="py-2 pr-2 text-gray-800 truncate max-w-[120px]">' + escHtml(r.nama) + '</td>';
            r.scores.forEach(function (s) {
                var present = s !== null;
                cells += '<td class="py-2 pr-2 text-right font-semibold whitespace-nowrap ' + (present ? 'text-blue-600' : 'text-gray-300') + '">' + (present ? s.toLocaleString('id-ID') : '-') + '</td>';
            });
            tr.innerHTML = cells;
            body.appendChild(tr);
        });
    }

    function renderPetugas(list) {
        var container = document.getElementById('petugasGrid');
        if (!container) return;
        container.innerHTML = '';
        var MAX_BAR = 80;
        list.forEach(function (pt, i) {
            var total = pt.gerai;
            var bars = ['A', 'B', 'C', 'D', 'E'].map(function (gd) {
                var c = pt.grade[gd] || 0;
                var pct = total > 0 ? c / total * 100 : 0;
                var bh = Math.round(pct / 100 * MAX_BAR);
                return '<div class="flex-1 flex flex-col items-center justify-end">' +
                    '<span class="text-sm font-semibold text-gray-700 mb-0.5">' + c.toLocaleString('id-ID') + '</span>' +
                    '<div class="w-6 rounded-t overflow-hidden bg-gray-100" style="height:' + MAX_BAR + 'px;position:relative">' +
                    '<div class="w-full rounded-t transition-all duration-500" style="height:' + bh + 'px;position:absolute;bottom:0;left:0;background:' + GRADE_COLORS[gd] + '"></div>' +
                    '</div>' +
                    '<span class="mt-1.5 inline-flex items-center justify-center w-5 h-5 rounded-full text-white text-xs font-bold" style="background:' + GRADE_COLORS[gd] + '">' + gd + '</span>' +
                    '<span class="text-xs text-gray-500 mt-0.5">' + pct.toFixed(1).replace('.', ',') + '%</span>' +
                    '</div>';
            }).join('');
            var card = document.createElement('div');
            card.className = 'mars-analytics-petugas-card bg-white rounded-xl shadow-md p-5 flex flex-col';
            card.style.borderTop = '4px solid ' + PETUGAS_COLORS[i % PETUGAS_COLORS.length];
            card.innerHTML = '<h3 class="font-semibold text-gray-800">' + escHtml(pt.name) + '</h3>' +
                '<p class="text-xs text-gray-500 mt-1">Total Gerai: <span class="font-semibold text-gray-800">' + total.toLocaleString('id-ID') + '</span></p>' +
                '<div class="flex items-end justify-around gap-1 mt-3">' + bars + '</div>';
            container.appendChild(card);
        });
    }

    var gradeTrendChart = null;
    var gradeTrendData = [];
    var gradeTrendMobile = null;

    function renderGradeTrend(trend) {
        gradeTrendData = trend || [];
        if (typeof Chart === 'undefined') return;
        if (gradeTrendChart) {
            gradeTrendChart.destroy();
            gradeTrendChart = null;
        }
        if (!trend || !trend.length) return;
        var ctx = document.getElementById('gradeTrendChart');
        if (!ctx) return;
        var mobileChart = window.matchMedia('(max-width: 767px)').matches;
        gradeTrendMobile = mobileChart;
        var stage = ctx.parentElement;
        stage.style.width = mobileChart ? Math.max(760, trend.length * 92) + 'px' : '';

        function compactPeriodLabel(label) {
            var match = String(label).match(/^(.+?)\s*-\s*(.+?)\s+(\d{4})$/);
            return match ? [match[1].slice(0, 3) + ' - ' + match[2].slice(0, 3), match[3]] : label;
        }

        gradeTrendChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: trend.map(function (t) { return mobileChart ? compactPeriodLabel(t.periode) : t.periode; }),
                datasets: ['A', 'B', 'C', 'D', 'E'].map(function (gd) {
                    return {
                        label: 'Grade ' + gd,
                        data: trend.map(function (t) { return t[gd]; }),
                        borderColor: GRADE_COLORS[gd],
                        backgroundColor: GRADE_COLORS[gd],
                        fill: false,
                        tension: 0.3,
                        pointRadius: mobileChart ? 2 : 3,
                        pointHoverRadius: mobileChart ? 4 : 5
                    };
                })
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: mobileChart ? 10 : 16,
                            font: { size: mobileChart ? 10 : 12 }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            title: function (items) {
                                return items.length && trend[items[0].dataIndex] ? trend[items[0].dataIndex].periode : '';
                            },
                            label: function (c) {
                                var total = trend[c.dataIndex] ? trend[c.dataIndex].total : 0;
                                return c.dataset.label + ': ' + c.parsed.y.toLocaleString('id-ID') + '% (dari ' + total.toLocaleString('id-ID') + ' gerai)';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            maxRotation: 0,
                            minRotation: 0,
                            autoSkip: !mobileChart,
                            maxTicksLimit: mobileChart ? trend.length : 10
                        }
                    },
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: { callback: function (v) { return v + '%'; } }
                    }
                }
            }
        });
    }

    var gradeTrendResizeTimer = null;
    window.addEventListener('resize', function () {
        clearTimeout(gradeTrendResizeTimer);
        gradeTrendResizeTimer = setTimeout(function () {
            if (!gradeTrendData.length) return;
            var isMobile = window.matchMedia('(max-width: 767px)').matches;
            if (isMobile !== gradeTrendMobile) {
                renderGradeTrend(gradeTrendData);
            }
        }, 200);
    });

    function render(d) {
        var g = d.gerai;
        document.getElementById('geraiTotal').textContent = g.total.toLocaleString('id-ID');
        document.getElementById('geraiTimur').textContent = g.timur.toLocaleString('id-ID');
        document.getElementById('geraiBarat').textContent = g.barat.toLocaleString('id-ID');

        var p = d.perdana;
        document.getElementById('perdanaTotal').textContent = p.total.toLocaleString('id-ID');
        document.getElementById('perdanaTimur').textContent = p.timur.toLocaleString('id-ID');
        document.getElementById('perdanaBarat').textContent = p.barat.toLocaleString('id-ID');
        document.getElementById('perdanaDari').textContent = d.gerai.total.toLocaleString('id-ID');

        var pt = p.total, pb = p.barat, pm = p.timur;
        var donutB = pt > 0 ? pb / pt * 100 : 0;
        var donutT = pt > 0 ? pm / pt * 100 : 0;
        document.getElementById('perdanaDonutBarat').setAttribute('stroke-dasharray', donutB + ' 100');
        document.getElementById('perdanaDonutTimur').setAttribute('stroke-dasharray', donutT + ' 100');
        document.getElementById('perdanaDonutTimur').setAttribute('stroke-dashoffset', -donutB);

        var nc = d.nilaiChange;
        document.getElementById('nilaiChangeTotal').textContent = nc.total.toLocaleString('id-ID');
        document.getElementById('nilaiNaik').textContent = nc.naik.toLocaleString('id-ID');
        document.getElementById('nilaiSama').textContent = nc.sama.toLocaleString('id-ID');
        document.getElementById('nilaiTurun').textContent = nc.turun.toLocaleString('id-ID');

        var nd = d.nilaiDist || { total: 0, ge975: 0, lt975: 0 };
        document.getElementById('nilaiDistTotal').textContent = nd.total.toLocaleString('id-ID');
        document.getElementById('nilaiGe975').textContent = nd.ge975.toLocaleString('id-ID');
        document.getElementById('nilaiLt975').textContent = nd.lt975.toLocaleString('id-ID');
        document.getElementById('nilaiGe975Pct').textContent = (nd.total > 0 ? nd.ge975 / nd.total * 100 : 0).toFixed(1).replace('.', ',');
        document.getElementById('nilaiLt975Pct').textContent = (nd.total > 0 ? nd.lt975 / nd.total * 100 : 0).toFixed(1).replace('.', ',');

        var gc = d.gradeChange;
        document.getElementById('gradeChangeTotal').textContent = gc.total.toLocaleString('id-ID');
        document.getElementById('gradeNaik').textContent = gc.naik.toLocaleString('id-ID');
        document.getElementById('gradeSama').textContent = gc.sama.toLocaleString('id-ID');
        document.getElementById('gradeTurun').textContent = gc.turun.toLocaleString('id-ID');

        var ga = d.gradeArea || { barat: {}, timur: {} };
        var sumGrades = function (o) { return (o.A || 0) + (o.B || 0) + (o.C || 0) + (o.D || 0) + (o.E || 0); };
        document.getElementById('gradeBaratTotal').textContent = sumGrades(ga.barat).toLocaleString('id-ID');
        document.getElementById('gradeTimurTotal').textContent = sumGrades(ga.timur).toLocaleString('id-ID');
        renderGradeList('gradeBaratList', ga.barat);
        renderGradeList('gradeTimurList', ga.timur);

        var gp = p.gradeArea || { barat: {}, timur: {} };
        document.getElementById('gradePerdanaBaratTotal').textContent = sumGrades(gp.barat).toLocaleString('id-ID');
        document.getElementById('gradePerdanaTimurTotal').textContent = sumGrades(gp.timur).toLocaleString('id-ID');
        renderGradeList('gradePerdanaBaratList', gp.barat);
        renderGradeList('gradePerdanaTimurList', gp.timur);

        renderPetugas(d.petugas || []);

        renderTopBottom('top', d.lastPeriodLabels || [], d.topGerai || [], 1, 1);
        renderTopBottom('bot', d.lastPeriodLabels || [], d.bottomGerai || [], Math.max(1, d.gerai.total - (d.bottomGerai || []).length + 1), 1);

        renderGradeTrend(d.gradeTrend || []);

        var total = d.totalNilai;
        document.getElementById('gradeTotal').textContent = total.toLocaleString('id-ID');
        ['A', 'B', 'C', 'D', 'E'].forEach(function (gd) {
            var c = d.grade[gd] || 0;
            var pct = total > 0 ? c / total * 100 : 0;
            document.getElementById('grade' + gd).textContent = c.toLocaleString('id-ID');
            document.getElementById('grade' + gd + 'Pct').textContent = pct.toFixed(2).replace('.', ',') + '%';
            setBar('grade' + gd + 'Bar', pct);
        });

        var notice = document.getElementById('emptyNotice');
        if (notice) notice.classList.toggle('hidden', total > 0);
    }

    window.loadAnalytics = function (period) {
        fetch('/data-analytics/chart-data?period=' + encodeURIComponent(period))
            .then(function (r) { return r.json(); })
            .then(render)
            .catch(function (err) { console.error('Gagal memuat data analytics:', err); });
    };

    document.addEventListener('DOMContentLoaded', function () {
        var dataEl = document.getElementById('dataAnalyticsInitialData');
        if (!dataEl) return;
        try {
            render(JSON.parse(dataEl.textContent || '{}'));
        } catch (err) {
            console.error('Gagal parse data analytics:', err);
        }
    });
})();
