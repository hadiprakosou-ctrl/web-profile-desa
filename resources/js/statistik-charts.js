const palette = ['#185480', '#4699CB', '#0F2F48', '#1D74B7', '#80B5D6', '#102F4B'];

let chartModulePromise = null;

async function loadChartConstructor() {
    if (!chartModulePromise) {
        chartModulePromise = import('chart.js').then((mod) => {
            mod.Chart.register(
                mod.BarController,
                mod.BarElement,
                mod.DoughnutController,
                mod.ArcElement,
                mod.CategoryScale,
                mod.LinearScale,
                mod.Tooltip,
                mod.Legend
            );
            return mod.Chart;
        });
    }
    return chartModulePromise;
}

function renderSingleChart(Chart, canvas) {
    if (canvas.dataset.chartRendered === '1') return;
    canvas.dataset.chartRendered = '1';

    const type = canvas.dataset.chartType;
    const labels = JSON.parse(canvas.dataset.labels || '[]');
    const values = JSON.parse(canvas.dataset.values || '[]');

    if (!labels.length) return;

    const isMobile = window.innerWidth < 640;
    const shortenLabel = (text, maxLen) => {
        if (!isMobile || text.length <= maxLen) return text;
        const clean = text.replace(/\s*\([^)]*\)/g, '').trim();
        return clean.length <= maxLen ? clean : clean.slice(0, maxLen - 1) + '...';
    };

    if (type === 'doughnut') {
        const hideLegend = canvas.dataset.hideLegend === '1';
        const tooltipPrefix = canvas.dataset.tooltipPrefix || '';
        const customColors = canvas.dataset.colors ? JSON.parse(canvas.dataset.colors) : null;

        new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: labels.map((_, i) => (customColors?.[i] ?? palette[i % palette.length])),
                    borderColor: '#FDFDFD',
                    borderWidth: 2,
                }],
            },
            options: {
                animation: false,
                responsive: true,
                maintainAspectRatio: false,
                cutout: hideLegend ? '58%' : '50%',
                plugins: {
                    legend: {
                        display: !hideLegend,
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            color: '#081D2E',
                            font: { size: isMobile ? 11 : 12 },
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const val = Number(ctx.raw || 0).toLocaleString('id-ID');
                                return `${ctx.label}: ${tooltipPrefix}${val}`;
                            },
                        },
                    },
                },
            },
        });
        return;
    }

    const isHorizontal = type === 'horizontal_bar';
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: labels.map((l) => shortenLabel(l, isHorizontal ? 16 : 14)),
            datasets: [{
                label: 'Jumlah Penduduk',
                data: values,
                backgroundColor: labels.map((_, i) => (i % 2 === 0 ? '#185480' : '#4699CB')),
                borderRadius: 4,
            }],
        },
        options: {
            animation: false,
            indexAxis: isHorizontal ? 'y' : 'x',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: (items) => {
                            const idx = items?.[0]?.dataIndex ?? 0;
                            return labels[idx] ?? '';
                        },
                    },
                },
            },
            scales: {
                x: {
                    grid: { color: '#DCE6EE' },
                    ticks: { color: '#4A6073', font: { size: isMobile ? 10 : 12 } },
                },
                y: {
                    grid: { color: '#DCE6EE' },
                    ticks: { color: '#081D2E', font: { size: isMobile ? 11 : 12 } },
                },
            },
        },
    });
}

function initStatistikCharts() {
    const canvases = Array.from(document.querySelectorAll('canvas[data-stat-chart]'));
    if (!canvases.length) return;

    if (!('IntersectionObserver' in window)) {
        loadChartConstructor().then((Chart) => {
            canvases.forEach((canvas) => renderSingleChart(Chart, canvas));
        });
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            const visible = entries.filter((entry) => entry.isIntersecting).map((entry) => entry.target);
            if (!visible.length) return;

            visible.forEach((canvas) => observer.unobserve(canvas));
            loadChartConstructor().then((Chart) => {
                visible.forEach((canvas, idx) => {
                    window.setTimeout(() => renderSingleChart(Chart, canvas), idx * 16);
                });
            });
        },
        { rootMargin: '120px 0px' }
    );

    canvases.forEach((canvas) => observer.observe(canvas));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initStatistikCharts);
} else {
    initStatistikCharts();
}
