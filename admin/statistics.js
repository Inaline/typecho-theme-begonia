/**
 * 后台「Begonia → 数据统计」图表脚本
 *
 * 读取页面内嵌的 JSON 数据，用 Chart.js 绘制访问 / 发布 / 评论趋势折线图：
 *   - 只在对应分组显示时初始化，切换分组后调用 resize()
 *   - 双序列显示图例，末端在空间允许时直接标注数值
 *   - 悬停显示同日期全部序列的提示框并绘制竖向参考线
 *   - Chart.js 不可用时显示提示，页面数据列表仍可阅读
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-begonia-settings]');
    if (!root) {
        return;
    }

    var dataEl = document.getElementById('begonia-stats-chart-data');
    if (!dataEl) {
        return;
    }

    var chartData = {};
    try {
        chartData = JSON.parse(dataEl.textContent || '{}') || {};
    } catch (e) {
        chartData = {};
    }
    if (typeof chartData !== 'object' || Array.isArray(chartData)) {
        chartData = {};
    }

    var reducedMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var rootStyle = window.getComputedStyle(root);

    function readColor(name, fallback) {
        var value = rootStyle.getPropertyValue(name);
        value = value ? String(value).trim() : '';
        return value || fallback;
    }

    var COLORS = {
        series1: readColor('--begonia-chart-1', '#2F7FB8'),
        series2: readColor('--begonia-chart-2', '#C97B45'),
        grid: readColor('--begonia-chart-grid', '#E4E4E0'),
        axis: readColor('--begonia-chart-axis', '#777777'),
        legend: readColor('--begonia-chart-legend', '#555555'),
        label: readColor('--begonia-chart-label', '#555555'),
        surface: readColor('--begonia-chart-surface', '#F6F6F3'),
        crosshair: readColor('--begonia-chart-crosshair', '#C2C2C2')
    };

    function parseDateKey(key) {
        var raw = String(key == null ? '' : key);
        var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(raw);
        if (!match) {
            return { short: raw, long: raw };
        }
        return {
            short: parseInt(match[2], 10) + '/' + parseInt(match[3], 10),
            long: match[1] + '年' + parseInt(match[2], 10) + '月' + parseInt(match[3], 10) + '日'
        };
    }

    function formatNumber(value) {
        var num = Number(value);
        if (!isFinite(num)) {
            num = 0;
        }
        num = Math.round(num);
        return String(num).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    function hexToRgba(hex, alpha) {
        var value = String(hex || '').replace('#', '');
        if (value.length === 3) {
            value = value.charAt(0) + value.charAt(0)
                + value.charAt(1) + value.charAt(1)
                + value.charAt(2) + value.charAt(2);
        }
        if (!/^[0-9a-fA-F]{6}$/.test(value)) {
            return 'rgba(47, 127, 184, ' + alpha + ')';
        }
        return 'rgba('
            + parseInt(value.substring(0, 2), 16) + ', '
            + parseInt(value.substring(2, 4), 16) + ', '
            + parseInt(value.substring(4, 6), 16) + ', '
            + alpha + ')';
    }

    var charts = {};

    /* ---------- 悬停参考线 ---------- */

    var crosshairPlugin = {
        id: 'begoniaCrosshair',
        afterDatasetsDraw: function (chart) {
            var active = typeof chart.getActiveElements === 'function'
                ? chart.getActiveElements()
                : [];
            if (!active.length || !active[0].element) {
                return;
            }
            var x = active[0].element.x;
            if (typeof x !== 'number' || !isFinite(x)) {
                return;
            }
            var ctx = chart.ctx;
            ctx.save();
            ctx.beginPath();
            ctx.moveTo(x, chart.chartArea.top);
            ctx.lineTo(x, chart.chartArea.bottom);
            ctx.lineWidth = 1;
            ctx.strokeStyle = COLORS.crosshair;
            ctx.stroke();
            ctx.restore();
        }
    };

    /* ---------- 折线末端数值标注 ---------- */

    function drawEndLabels(chart) {
        var datasets = (chart.data && chart.data.datasets) || [];
        if (!datasets.length) {
            return;
        }

        var labels = [];
        datasets.forEach(function (dataset, index) {
            var meta = chart.getDatasetMeta(index);
            var points = (meta && meta.data) || [];
            var values = dataset.data || [];
            if (!points.length || !values.length) {
                return;
            }
            var last = points[points.length - 1];
            if (!last || !isFinite(last.x) || !isFinite(last.y)) {
                return;
            }
            labels.push({
                x: last.x,
                y: last.y,
                text: formatNumber(values[values.length - 1]),
                color: dataset.borderColor || COLORS.series1
            });
        });

        if (!labels.length) {
            return;
        }

        if (labels.length > 1) {
            var ys = labels.map(function (item) {
                return item.y;
            }).sort(function (a, b) {
                return a - b;
            });
            for (var i = 1; i < ys.length; i++) {
                if (ys[i] - ys[i - 1] < 16) {
                    // 两条线末端标签会重叠时交给图例与提示框，不强行错开
                    return;
                }
            }
        }

        var ctx = chart.ctx;
        var keyWidth = 8;
        var gap = 4;
        ctx.save();
        ctx.font = '600 11px -apple-system, BlinkMacSystemFont, "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        labels.forEach(function (item) {
            var textWidth = ctx.measureText(item.text).width;
            var x = chart.chartArea.right + 8;
            if (x + keyWidth + gap + textWidth > chart.width - 2) {
                return;
            }
            var y = Math.min(
                Math.max(item.y, chart.chartArea.top + 8),
                chart.chartArea.bottom - 8
            );
            ctx.strokeStyle = item.color;
            ctx.lineWidth = 2;
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.moveTo(x, y);
            ctx.lineTo(x + keyWidth, y);
            ctx.stroke();
            ctx.fillStyle = COLORS.label;
            ctx.fillText(item.text, x + keyWidth + gap, y);
        });
        ctx.restore();
    }

    var endLabelPlugin = {
        id: 'begoniaEndLabels',
        afterDatasetsDraw: drawEndLabels
    };

    /* ---------- 自定义提示框（数值在前、名称在后，使用 DOM 文本节点） ---------- */

    function createExternalTooltip(wrap) {
        var tooltipEl = null;

        function ensureElement() {
            if (!tooltipEl) {
                tooltipEl = document.createElement('div');
                tooltipEl.className = 'begonia-stats-tooltip';
                tooltipEl.hidden = true;
                wrap.appendChild(tooltipEl);
            }
            return tooltipEl;
        }

        return function (context) {
            var tooltip = context.tooltip;
            var node = ensureElement();

            if (!tooltip || tooltip.opacity === 0 || !tooltip.dataPoints || !tooltip.dataPoints.length) {
                node.hidden = true;
                return;
            }

            var chart = context.chart;
            var labels = (chart.data && chart.data.labels) || [];
            var dataIndex = tooltip.dataPoints[0].dataIndex;

            node.textContent = '';
            var title = document.createElement('div');
            title.className = 'begonia-stats-tooltip-title';
            title.textContent = parseDateKey(labels[dataIndex]).long;
            node.appendChild(title);

            tooltip.dataPoints.forEach(function (point) {
                var row = document.createElement('div');
                row.className = 'begonia-stats-tooltip-row';

                var key = document.createElement('span');
                key.className = 'begonia-stats-tooltip-key';
                key.style.backgroundColor = point.dataset.borderColor || COLORS.series1;

                var value = document.createElement('strong');
                value.className = 'begonia-stats-tooltip-value';
                value.textContent = formatNumber(point.parsed.y);

                var name = document.createElement('span');
                name.className = 'begonia-stats-tooltip-name';
                name.textContent = point.dataset.label || '';

                row.appendChild(key);
                row.appendChild(value);
                row.appendChild(name);
                node.appendChild(row);
            });

            node.hidden = false;
            node.style.visibility = 'hidden';
            node.style.left = '0px';
            node.style.top = '0px';

            var width = node.offsetWidth;
            var height = node.offsetHeight;
            var x = tooltip.caretX + 12;
            if (x + width > wrap.clientWidth - 8) {
                x = tooltip.caretX - width - 12;
            }
            if (x < 8) {
                x = 8;
            }
            var y = tooltip.caretY - height - 12;
            if (y < 4) {
                y = tooltip.caretY + 12;
            }
            if (y + height > wrap.clientHeight - 4) {
                y = Math.max(4, wrap.clientHeight - height - 4);
            }

            node.style.left = Math.round(x) + 'px';
            node.style.top = Math.round(y) + 'px';
            node.style.visibility = 'visible';
        };
    }

    /* ---------- 图表配置 ---------- */

    function buildChartConfig(wrap, data) {
        var labels = Array.isArray(data.labels) ? data.labels : [];
        var sources = Array.isArray(data.datasets) ? data.datasets : [];
        var showPoints = labels.length <= 14;

        var datasets = sources.map(function (source, index) {
            var color = index === 0 ? COLORS.series1 : COLORS.series2;
            return {
                label: source.label || '',
                data: Array.isArray(source.data) ? source.data : [],
                borderColor: color,
                backgroundColor: hexToRgba(color, 0.1),
                borderWidth: 2,
                fill: true,
                tension: 0.25,
                cubicInterpolationMode: 'monotone',
                pointRadius: showPoints ? 3 : 0,
                pointHoverRadius: 5,
                pointHitRadius: 14,
                pointBackgroundColor: color,
                pointBorderColor: COLORS.surface,
                pointBorderWidth: 2,
                pointHoverBackgroundColor: color,
                pointHoverBorderColor: COLORS.surface,
                pointHoverBorderWidth: 2
            };
        });

        var hasLegend = datasets.length > 1;

        return {
            type: 'line',
            data: {
                labels: labels,
                datasets: datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: reducedMotion ? false : { duration: 300 },
                interaction: {
                    mode: 'index',
                    intersect: false,
                    axis: 'x'
                },
                layout: {
                    padding: { top: hasLegend ? 38 : 8, right: 64, left: 0, bottom: 0 }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        enabled: false,
                        external: createExternalTooltip(wrap),
                        mode: 'index',
                        intersect: false
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: COLORS.axis,
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: labels.length <= 10 ? labels.length : 8,
                            padding: 6,
                            font: { size: 11 },
                            callback: function (value) {
                                return parseDateKey(labels[value]).short;
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grace: '10%',
                        grid: {
                            color: COLORS.grid,
                            drawTicks: false,
                            lineWidth: 1
                        },
                        border: { display: false },
                        ticks: {
                            color: COLORS.axis,
                            precision: 0,
                            maxTicksLimit: 5,
                            padding: 8,
                            font: { size: 11 },
                            callback: function (value) {
                                return formatNumber(value);
                            }
                        }
                    }
                }
            },
            plugins: [crosshairPlugin, endLabelPlugin]
        };
    }

    function showChartError(wrap, canvas) {
        if (canvas) {
            canvas.hidden = true;
        }
        var error = wrap.querySelector('[data-begonia-chart-error]');
        if (error) {
            error.hidden = false;
        }
    }

    /* ---------- 图例（折线线段作为序列标识） ---------- */

    function renderLegend(wrap, datasets) {
        var legend = wrap.querySelector('[data-begonia-chart-legend]');
        if (!datasets || datasets.length <= 1) {
            if (legend) {
                legend.hidden = true;
            }
            return;
        }
        if (!legend) {
            legend = document.createElement('div');
            legend.className = 'begonia-stats-legend';
            legend.setAttribute('data-begonia-chart-legend', '');
            wrap.appendChild(legend);
        }
        legend.textContent = '';
        datasets.forEach(function (dataset, index) {
            var color = index === 0 ? COLORS.series1 : COLORS.series2;
            var item = document.createElement('span');
            item.className = 'begonia-stats-legend-item';

            var key = document.createElement('span');
            key.className = 'begonia-stats-legend-key';
            key.style.backgroundColor = color;

            var name = document.createElement('span');
            name.className = 'begonia-stats-legend-name';
            name.textContent = dataset.label || '';

            item.appendChild(key);
            item.appendChild(name);
            legend.appendChild(item);
        });
        legend.hidden = false;
    }

    function initChart(name) {
        var data = chartData[name];
        if (!data) {
            return;
        }
        if (charts[name]) {
            charts[name].resize();
            return;
        }

        var canvas = root.querySelector('canvas[data-begonia-chart="' + name + '"]');
        if (!canvas || typeof canvas.closest !== 'function') {
            return;
        }
        var wrap = canvas.closest('[data-begonia-chart-wrap]');
        if (!wrap) {
            return;
        }

        if (typeof window.Chart === 'undefined') {
            showChartError(wrap, canvas);
            return;
        }

        try {
            renderLegend(wrap, Array.isArray(data.datasets) ? data.datasets : []);
            charts[name] = new window.Chart(canvas.getContext('2d'), buildChartConfig(wrap, data));
        } catch (e) {
            showChartError(wrap, canvas);
        }
    }

    root.addEventListener('begonia:panelchange', function (event) {
        var name = event && event.detail ? event.detail.name : '';
        if (name) {
            initChart(name);
        }
    });

    // 首屏直接打开带锚点 / panel 参数的分组时，页面加载后立即绘制当前可见图表
    var activePanel = root.querySelector('[data-begonia-panel].is-active');
    if (activePanel) {
        initChart(activePanel.getAttribute('data-begonia-panel'));
    }
})();
