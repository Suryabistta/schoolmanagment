// Chart.js for admin/console analytics. Loaded on demand (dynamic import), so pages without charts
// never download it. Colours come from CSS variables (see resources/css/admin.css: --viz-*).

let chartLib;

async function loadChart() {
    if (!chartLib) {
        const { Chart, registerables } = await import('chart.js');
        Chart.register(...registerables);
        const css = getComputedStyle(document.documentElement);
        Chart.defaults.font.family = css.getPropertyValue('--font-sans').trim() || 'system-ui, sans-serif';
        Chart.defaults.font.size = 12;
        Chart.defaults.color = css.getPropertyValue('--viz-text-secondary').trim() || '#52514e';
        Chart.defaults.borderColor = css.getPropertyValue('--viz-grid').trim() || '#e7e5e4';
        Chart.defaults.plugins.legend.labels.boxWidth = 10;
        Chart.defaults.plugins.legend.labels.boxHeight = 10;
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.tooltip.backgroundColor = '#0b0b0b';
        Chart.defaults.plugins.tooltip.padding = 10;
        Chart.defaults.plugins.tooltip.cornerRadius = 6;
        Chart.defaults.maintainAspectRatio = false;
        // One short draw-in (250 ms), none when the reader asks for less motion.
        Chart.defaults.animation.duration = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 250;
        chartLib = Chart;
    }
    return chartLib;
}

/** Resolves "var(--viz-series-1)" strings in a config to real colours. */
function resolveColors(value, css) {
    if (typeof value === 'string' && value.startsWith('var(')) {
        return css.getPropertyValue(value.slice(4, -1).trim()).trim();
    }
    if (Array.isArray(value)) return value.map((v) => resolveColors(v, css));
    if (value && typeof value === 'object') {
        return Object.fromEntries(Object.entries(value).map(([k, v]) => [k, resolveColors(v, css)]));
    }
    return value;
}

/** Formats axis/tooltip numbers: "rs" (रु 12,345), "pct" (93.5%), or plain. */
function formatter(kind) {
    const nf = new Intl.NumberFormat('en-IN', { maximumFractionDigits: 1 });
    const rupees = 'रु '; // as Money::format prints amounts everywhere else
    if (kind === 'rs') return (v) => rupees + nf.format(v);
    if (kind === 'pct') return (v) => nf.format(v) + '%';
    return (v) => nf.format(v);
}

export function registerCharts(Alpine) {
    Alpine.data('chart', (config, format = null) => ({
        chart: null,
        ready: false, // a skeleton shows until Chart.js has loaded and drawn
        async init() {
            const Chart = await loadChart();
            const css = getComputedStyle(document.documentElement);
            const cfg = resolveColors(structuredClone(config), css);
            if (format) {
                const f = formatter(format);
                const horizontal = cfg.options?.indexAxis === 'y';
                cfg.options ??= {};
                cfg.options.scales ??= {};
                const axis = horizontal ? 'x' : 'y';
                const scale = cfg.options.scales[axis] ?? {};
                cfg.options.scales[axis] = { ...scale, ticks: { ...(scale.ticks ?? {}), callback: f } };
                cfg.options.plugins ??= {};
                cfg.options.plugins.tooltip = {
                    ...(cfg.options.plugins.tooltip ?? {}),
                    callbacks: { label: (ctx) => `${ctx.dataset.label ? ctx.dataset.label + ': ' : ''}${f(ctx.parsed[horizontal ? 'x' : 'y'] ?? ctx.parsed)}` },
                };
            }
            this.chart = new Chart(this.$refs.canvas, cfg);
            this.ready = true;
        },
        destroy() {
            this.chart?.destroy();
        },
    }));
}
