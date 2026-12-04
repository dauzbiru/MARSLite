(function () {
    var dataEl = document.getElementById('rekapPageData');
    var pageData = {};
    if (dataEl) {
        try {
            pageData = JSON.parse(dataEl.textContent || '{}');
        } catch (_) {
            pageData = {};
        }
    }

    var geraiList = pageData.gerais || [];
    var input = document.getElementById('geraiSearch');
    var suggest = document.getElementById('geraiSuggest');

    function renderSuggest(filter) {
        if (!suggest) return;
        var q = filter.toLowerCase();
        var items = geraiList.filter(function (g) {
            return g.kode.toLowerCase().indexOf(q) !== -1 || g.nama.toLowerCase().indexOf(q) !== -1;
        });
        suggest.innerHTML = '';
        if (items.length === 0) {
            suggest.classList.add('hidden');
            return;
        }
        items.forEach(function (g) {
            var li = document.createElement('li');
            li.className = 'px-3 py-2.5 cursor-pointer hover:bg-blue-50 border-b border-gray-100 text-sm truncate';
            li.textContent = g.kode + ' - ' + g.nama;
            li.addEventListener('click', function () {
                input.value = g.kode;
                suggest.classList.add('hidden');
                input.closest('form').submit();
            });
            suggest.appendChild(li);
        });
        suggest.classList.remove('hidden');
    }

    var expandTimer;
    window.onSearchInput = function (val) {
        clearTimeout(expandTimer);
        expandTimer = setTimeout(function () {
            var q = val.trim().toLowerCase();
            var exact = q !== '' && geraiList.some(function (g) {
                return g.kode.toLowerCase() === q;
            });
            if (exact) {
                input.closest('form').submit();
                return;
            }
            renderSuggest(val);
        }, 250);
    };

    if (input && suggest) {
        input.addEventListener('blur', function () {
            setTimeout(function () {
                suggest.classList.add('hidden');
            }, 200);
        });
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.relative')) suggest.classList.add('hidden');
        });
    }

    if (pageData.hasChart && Array.isArray(pageData.periods) && pageData.periods.length > 0 && typeof Chart !== 'undefined') {
        var rawPeriods = pageData.periods;
        var labelData = rawPeriods.map(function (p) { return p.periode; });
        var nilaiData = rawPeriods.map(function (p) { return p.nilai; });
        var gradeData = rawPeriods.map(function (p) { return p.grade; });
        var selectedIdx = rawPeriods.findIndex(function (p) { return p.selected; });
        var STANDAR = 975;

        function gradeColor(g) {
            if (!g) return '#94a3b8';
            if (g === 'A') return '#16a34a';
            if (g === 'B') return '#2563eb';
            if (g === 'C') return '#eab308';
            if (g === 'D') return '#f97316';
            return '#dc2626';
        }

        var canvas = document.getElementById('performaChart');
        if (canvas) {
            var ctx = canvas.getContext('2d');
            if (typeof ChartDataLabels !== 'undefined') {
                Chart.register(ChartDataLabels);
            }

            var gradient = ctx.createLinearGradient(0, 0, 0, 340);
            gradient.addColorStop(0, 'rgba(37, 99, 235, 0.32)');
            gradient.addColorStop(0.55, 'rgba(37, 99, 235, 0.10)');
            gradient.addColorStop(1, 'rgba(37, 99, 235, 0)');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labelData,
                    datasets: [
                        {
                            label: 'Nilai',
                            data: nilaiData,
                            borderColor: '#2563eb',
                            backgroundColor: gradient,
                            borderWidth: 3,
                            borderCapStyle: 'round',
                            borderJoinStyle: 'round',
                            pointBackgroundColor: nilaiData.map(function (v, i) { return gradeColor(gradeData[i]); }),
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2.5,
                            pointRadius: function (c) { return c.dataIndex === selectedIdx ? 7 : 5; },
                            pointHoverRadius: 11,
                            pointHoverBorderWidth: 3,
                            fill: true,
                            tension: 0.45,
                            spanGaps: true
                        },
                        {
                            label: 'Standar Nilai Kinerja',
                            data: nilaiData.map(function () { return STANDAR; }),
                            borderColor: 'rgba(220, 38, 38, 0.55)',
                            borderDash: [7, 5],
                            borderWidth: 1.5,
                            pointRadius: 0,
                            pointHoverRadius: 0,
                            fill: false,
                            tension: 0,
                            datalabels: { display: false }
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    layout: { padding: { top: 16, right: 6 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(15, 23, 42, 0.94)',
                            titleColor: '#e2e8f0',
                            bodyColor: '#ffffff',
                            padding: 12,
                            cornerRadius: 12,
                            displayColors: false,
                            titleFont: { weight: 'bold', size: 13 },
                            bodyFont: { size: 13 },
                            callbacks: {
                                title: function (items) { return items[0].label; },
                                label: function (item) {
                                    if (item.dataset.label === 'Standar Nilai Kinerja') {
                                        return 'Standar: ' + STANDAR;
                                    }
                                    var p = rawPeriods[item.dataIndex];
                                    var lines = ['Nilai: ' + item.formattedValue];
                                    if (p.grade) lines.push('Grade: ' + p.grade);
                                    if (p.rank !== null && p.rank !== undefined) lines.push('Peringkat: ' + p.rank + ' / ' + p.total);
                                    return lines;
                                }
                            }
                        },
                        datalabels: {
                            anchor: 'end',
                            align: 'bottom',
                            offset: 4,
                            color: '#1e293b',
                            font: { weight: 'bold', size: 12 },
                            padding: { top: 2, bottom: 2, left: 6, right: 6 },
                            backgroundColor: 'rgba(255,255,255,0.88)',
                            borderRadius: 8,
                            borderColor: function (c) { return gradeColor(gradeData[c.dataIndex]); },
                            borderWidth: 1.5,
                            formatter: function (value) { return value === null || value === undefined ? '' : value; }
                        }
                    },
                    scales: {
                        y: {
                            min: 700,
                            max: 1050,
                            grid: { color: 'rgba(0,0,0,0.05)', borderDash: [5, 5] },
                            border: { display: false },
                            ticks: { font: { size: 12 }, color: '#64748b', padding: 8 },
                            afterBuildTicks: function (axis) { axis.ticks = [700, 800, 900, 1000].map(function (v) { return { value: v }; }); }
                        },
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: 12 }, color: '#64748b', padding: 6, maxRotation: 30 }
                        }
                    }
                }
            });
        }
    }

    if (pageData.hasPoster) {
        var posterEl = document.getElementById('posterFull');
        var posterStage = document.getElementById('posterStage');
        var posterScale = 1;
        var posterNaturalW = 1;
        var posterLoaded = false;
        var dragging = false;
        var moved = false;
        var startX = 0, startY = 0, startScrollLeft = 0, startScrollTop = 0;

        function applyPosterScale() {
            if (!posterLoaded || !posterEl) return;
            posterEl.style.width = Math.round(posterNaturalW * posterScale) + 'px';
        }

        function fitPoster() {
            if (!posterStage) return;
            var availW = posterStage.clientWidth - 48;
            var availH = posterStage.clientHeight - 48;
            posterScale = Math.min(1, Math.min(availW / posterNaturalW, availH / (posterEl ? posterEl.naturalHeight || 1 : 1)));
            if (!isFinite(posterScale) || posterScale <= 0) posterScale = 1;
            applyPosterScale();
        }

        function initPoster() {
            if (!posterEl) return;
            posterNaturalW = posterEl.naturalWidth || 1;
            posterLoaded = true;
            var modal = document.getElementById('posterModal');
            if (modal && !modal.classList.contains('hidden')) {
                fitPoster();
            }
        }

        if (posterEl) {
            if (posterEl.complete) {
                initPoster();
            } else {
                posterEl.onload = initPoster;
            }
        }

        window.openPosterModal = function () {
            window.MARS.openModal('posterModal');
            document.body.style.overflow = 'hidden';
            if (posterLoaded) {
                fitPoster();
            } else {
                posterScale = 1;
                applyPosterScale();
            }
        };

        window.closePosterModal = function () {
            window.MARS.closeModal('posterModal');
            document.body.style.overflow = '';
            dragging = false;
            moved = false;
        };

        window.posterZoom = function (factor) {
            posterScale = Math.min(100, Math.max(0.15, posterScale * factor));
            applyPosterScale();
        };

        if (posterStage) {
            posterStage.addEventListener('wheel', function (e) {
                e.preventDefault();
                window.posterZoom(e.deltaY < 0 ? 1.2 : 1 / 1.2);
            }, { passive: false });

            posterStage.addEventListener('mousedown', function (e) {
                dragging = true;
                moved = false;
                startX = e.clientX;
                startY = e.clientY;
                startScrollLeft = posterStage.scrollLeft;
                startScrollTop = posterStage.scrollTop;
                posterStage.classList.add('cursor-grabbing');
            });

            document.addEventListener('mousemove', function (e) {
                if (!dragging) return;
                if (Math.abs(e.clientX - startX) > 3 || Math.abs(e.clientY - startY) > 3) moved = true;
                posterStage.scrollLeft = startScrollLeft - (e.clientX - startX);
                posterStage.scrollTop = startScrollTop - (e.clientY - startY);
            });

            document.addEventListener('mouseup', function () {
                dragging = false;
                posterStage.classList.remove('cursor-grabbing');
            });

            posterStage.addEventListener('click', function (e) {
                if (moved) {
                    moved = false;
                    return;
                }
                if (e.target === posterStage) window.closePosterModal();
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') window.closePosterModal();
        });
    }

    if (pageData.hasFranchiseeId) {
        window.toggleFranchiseeMenu = function (e) {
            e.stopPropagation();
            var d = document.getElementById('franchiseeDropdown');
            if (d) d.classList.toggle('hidden');
        };

        document.addEventListener('click', function (e) {
            var d = document.getElementById('franchiseeDropdown');
            if (d && !e.target.closest('#franchiseeMenu')) {
                d.classList.add('hidden');
            }
        });

        window.openChangePasswordModal = function () {
            var d = document.getElementById('franchiseeDropdown');
            if (d) d.classList.add('hidden');
            window.MARS.openModal('changePasswordModal');
        };

        window.closeChangePasswordModal = function () {
            window.MARS.closeModal('changePasswordModal');
        };

        if (pageData.hasPasswordErrors) {
            document.addEventListener('DOMContentLoaded', function () {
                window.MARS.openModal('changePasswordModal');
            });
        }
    }
})();
