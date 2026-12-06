import {
    Chart,
    LineController,
    LineElement,
    PointElement,
    BarController,
    BarElement,
    DoughnutController,
    ArcElement,
    LinearScale,
    CategoryScale,
    Legend,
    Tooltip,
    Filler,
} from 'chart.js';

Chart.register(
    LineController,
    LineElement,
    PointElement,
    BarController,
    BarElement,
    DoughnutController,
    ArcElement,
    LinearScale,
    CategoryScale,
    Legend,
    Tooltip,
    Filler
);

Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.color = '#a1a1aa';

const PALETTE = ['#f59e0b', '#ea580c', '#10b981', '#38bdf8', '#f43f5e'];

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const toNumber = (value) => {
    const parsed = Number.parseFloat(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

const compactTick = (value) => {
    const num = Number(value);
    if (num >= 1_000_000) {
        return `${(num / 1_000_000).toFixed(1)}M`;
    }
    if (num >= 1_000) {
        return `${(num / 1_000).toFixed(0)}k`;
    }

    return num;
};

const destroyChart = (canvas) => {
    const existing = canvas ? Chart.getChart(canvas) : undefined;
    if (existing) {
        existing.destroy();
    }
};

/**
 * Pola garis diagonal untuk isi area / segmen (hatched fill).
 */
const hatchPattern = (ctx, color, background = 'rgba(0, 0, 0, 0)') => {
    const tile = document.createElement('canvas');
    tile.width = 10;
    tile.height = 10;
    const pen = tile.getContext('2d');
    pen.fillStyle = background;
    pen.fillRect(0, 0, 10, 10);
    pen.strokeStyle = color;
    pen.lineWidth = 2;
    pen.beginPath();
    pen.moveTo(0, 10);
    pen.lineTo(10, 0);
    pen.moveTo(-2, 2);
    pen.lineTo(2, -2);
    pen.moveTo(8, 12);
    pen.lineTo(12, 8);
    pen.stroke();

    return ctx.createPattern(tile, 'repeat');
};

/**
 * Tooltip HTML kapsul kaca gelap dengan lencana nominal oranye.
 */
const glassTooltip = ({ chart, tooltip }) => {
    const parent = chart.canvas.parentNode;
    let box = parent.querySelector('.chart-glass-tooltip');

    if (!box) {
        box = document.createElement('div');
        box.className = 'chart-glass-tooltip';
        parent.appendChild(box);
    }

    if (tooltip.opacity === 0) {
        box.style.opacity = '0';

        return;
    }

    box.replaceChildren();

    (tooltip.title ?? []).forEach((title) => {
        const heading = document.createElement('div');
        heading.className = 'chart-glass-tooltip__title';
        heading.textContent = title;
        box.appendChild(heading);
    });

    (tooltip.dataPoints ?? []).forEach((point) => {
        const row = document.createElement('div');
        row.className = 'chart-glass-tooltip__row';

        const dot = document.createElement('span');
        dot.className = 'chart-glass-tooltip__dot';
        dot.style.background = point.dataset.borderColor ?? point.dataset.backgroundColor ?? '#f59e0b';

        const name = document.createElement('span');
        name.className = 'chart-glass-tooltip__name';
        name.textContent = point.dataset.label ?? point.label;

        const amount = document.createElement('span');
        amount.className = 'chart-glass-tooltip__amount';
        amount.textContent = rupiah.format(point.parsed.y ?? point.parsed ?? 0);

        row.append(dot, name, amount);
        box.appendChild(row);
    });

    const maxLeft = parent.clientWidth - box.offsetWidth - 4;
    box.style.opacity = '1';
    box.style.left = `${Math.max(4, Math.min(tooltip.caretX + 14, maxLeft))}px`;
    box.style.top = `${Math.max(4, tooltip.caretY - box.offsetHeight / 2)}px`;
};

const axisOptions = () => ({
    x: {
        grid: { display: false },
        border: { color: 'rgba(255, 255, 255, 0.08)' },
        ticks: {
            color: '#a1a1aa',
            maxRotation: 0,
            autoSkip: true,
            font: { family: "'JetBrains Mono', monospace", size: 10 },
        },
    },
    y: {
        beginAtZero: true,
        grid: { color: 'rgba(255, 255, 255, 0.06)' },
        border: { display: false },
        ticks: {
            color: '#a1a1aa',
            font: { family: "'JetBrains Mono', monospace", size: 10 },
            callback: compactTick,
        },
    },
});

const legendOptions = () => ({
    position: 'top',
    align: 'end',
    labels: {
        color: '#d4d4d8',
        usePointStyle: true,
        boxWidth: 8,
        font: { size: 12 },
    },
});

/**
 * Registry instance chart dashboard. Kunci = nama chart; nilai = instance Chart.js.
 * Satu-satunya tempat chart dibuat, dihancurkan, dan diperbarui.
 */
window.__tatakulaCharts = window.__tatakulaCharts || {};

const chartBuilders = {
    trend: (canvas, series) => {
        const ctx = canvas.getContext('2d');

        return {
            type: 'line',
            data: {
                labels: series.map((item) => item.label),
                datasets: [
                    {
                        label: 'Omzet',
                        data: series.map((item) => toNumber(item.revenue)),
                        borderColor: '#f59e0b',
                        backgroundColor: hatchPattern(ctx, 'rgba(245, 158, 11, 0.38)'),
                        borderWidth: 2.5,
                        tension: 0.42,
                        fill: 'origin',
                        pointRadius: 0,
                        pointHoverRadius: 5,
                    },
                    {
                        label: 'HPP',
                        data: series.map((item) => toNumber(item.cogs)),
                        borderColor: '#fb7185',
                        backgroundColor: 'transparent',
                        borderDash: [6, 5],
                        borderWidth: 2,
                        tension: 0.42,
                        pointRadius: 0,
                        pointHoverRadius: 5,
                    },
                    {
                        label: 'Laba Kotor',
                        data: series.map((item) => toNumber(item.gross_profit)),
                        borderColor: '#10b981',
                        backgroundColor: 'transparent',
                        borderWidth: 2.5,
                        tension: 0.42,
                        pointRadius: 0,
                        pointHoverRadius: 5,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: legendOptions(), tooltip: { enabled: false, external: glassTooltip } },
                scales: axisOptions(),
            },
        };
    },

    distribution: (canvas, slices) => {
        const ctx = canvas.getContext('2d');
        const colors = slices.map((_, index) => PALETTE[index % PALETTE.length]);
        const fills = colors.map((color, index) => (index === 0 ? hatchPattern(ctx, color, `${color}55`) : color));

        return {
            type: 'doughnut',
            data: {
                labels: slices.map((slice) => slice.label),
                datasets: [
                    {
                        label: 'Penjualan',
                        data: slices.map((slice) => toNumber(slice.value)),
                        backgroundColor: fills,
                        borderColor: colors,
                        borderWidth: 0,
                        borderRadius: 8,
                        spacing: 4,
                        hoverOffset: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: { legend: { display: false }, tooltip: { enabled: false, external: glassTooltip } },
            },
        };
    },

    cashFlow: (canvas, series) => ({
        type: 'bar',
        data: {
            labels: series.map((item) => item.label),
            datasets: [
                {
                    label: 'Pemasukan',
                    data: series.map((item) => toNumber(item.income)),
                    backgroundColor: '#10b981',
                    borderColor: '#10b981',
                    borderRadius: 8,
                    borderSkipped: false,
                    maxBarThickness: 18,
                },
                {
                    label: 'Belanja',
                    data: series.map((item) => toNumber(item.expense)),
                    backgroundColor: '#fb7185',
                    borderColor: '#fb7185',
                    borderRadius: 8,
                    borderSkipped: false,
                    maxBarThickness: 18,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: legendOptions(), tooltip: { enabled: false, external: glassTooltip } },
            scales: axisOptions(),
        },
    }),
};

const chartAlive = (chart) => Boolean(chart && chart.canvas && document.body.contains(chart.canvas));

/**
 * Buat chart baru atau perbarui yang ada tanpa menghancurkan kanvas.
 * Instance yatim (kanvas sudah lepas dari DOM) dibuang dulu.
 */
const mountChart = (name, canvas, series) => {
    if (!canvas) {
        return;
    }

    const registry = window.__tatakulaCharts;
    const existing = registry[name];
    const config = chartBuilders[name](canvas, series);

    if (chartAlive(existing) && existing.canvas === canvas) {
        existing.data.labels = config.data.labels;
        existing.data.datasets = config.data.datasets;
        existing.update('none');

        return;
    }

    if (existing) {
        existing.destroy();
    }

    destroyChart(canvas);
    registry[name] = new Chart(canvas, config);
};

const chartCanvas = (name) => document.querySelector(`[data-chart="${name}"] canvas`);

/**
 * Titik masuk dari event Livewire `dashboard-charts-updated`.
 */
window.renderTatakulaDashboardCharts = (payload = {}) => {
    const map = { trend: 'trend', distribution: 'distribution', cashFlow: 'cashFlow' };

    Object.entries(map).forEach(([key, name]) => {
        if (Array.isArray(payload[key])) {
            const canvas = chartCanvas(name);

            if (key === 'distribution' && payload[key].length === 0) {
                window.__tatakulaCharts[name]?.destroy();
                delete window.__tatakulaCharts[name];

                return;
            }

            mountChart(name, canvas, payload[key]);
        }
    });
};

const destroyAllCharts = () => {
    Object.values(window.__tatakulaCharts).forEach((chart) => chart?.destroy());
    window.__tatakulaCharts = {};
};

// Listener didaftarkan sekali walau skrip dievaluasi ulang (HMR / navigasi).
if (!window.__tatakulaChartListeners) {
    window.__tatakulaChartListeners = true;

    document.addEventListener('livewire:navigate', destroyAllCharts);
    window.addEventListener('dashboard-charts-updated', (event) => {
        window.renderTatakulaDashboardCharts(event.detail?.payload ?? event.detail ?? {});
    });
}

document.addEventListener('alpine:init', () => {
    const chartComponent = (name, key, initial) => ({
        series: initial,

        init() {
            this.$nextTick(() => mountChart(name, this.$refs.canvas, this.series));
        },

        destroy() {
            // Kanvas hanya dibuang bila elemennya benar-benar lepas dari DOM (navigasi), bukan saat morph Livewire.
            queueMicrotask(() => {
                const chart = window.__tatakulaCharts[name];
                if (chart && !document.body.contains(chart.canvas)) {
                    chart.destroy();
                    delete window.__tatakulaCharts[name];
                }
            });
        },
    });

    window.Alpine.data('salesChart', (initial = []) => chartComponent('trend', 'trend', initial));
    window.Alpine.data('distributionChart', (initial = []) => chartComponent('distribution', 'distribution', initial));
    window.Alpine.data('cashFlowChart', (initial = []) => chartComponent('cashFlow', 'cashFlow', initial));

    /**
     * Sparkline SVG untuk kartu KPI.
     */
    window.Alpine.data('sparkline', (values = [], width = 120, height = 36) => ({
        width,
        height,
        line: '',
        area: '',

        init() {
            const nums = values.map(toNumber);
            const max = Math.max(...nums, 1);
            const min = Math.min(...nums, 0);
            const span = max - min || 1;
            const step = nums.length > 1 ? width / (nums.length - 1) : width;
            const points = nums.map((n, i) => [i * step, height - 3 - ((n - min) / span) * (height - 6)]);

            this.line = points.map(([x, y], i) => `${i === 0 ? 'M' : 'L'}${x.toFixed(1)} ${y.toFixed(1)}`).join(' ');
            this.area = points.length ? `${this.line} L${width} ${height} L0 ${height} Z` : '';
        },
    }));

    /**
     * Gauge busur radial: margin aktual terhadap target.
     */
    window.Alpine.data('marginGauge', (percent = 0, target = 35) => ({
        circumference: 2 * Math.PI * 34 * 0.75,
        offset: 0,

        init() {
            const ratio = Math.min(Math.max(toNumber(percent) / (toNumber(target) || 1), 0), 1);
            this.offset = this.circumference * (1 - ratio);
        },
    }));
});


/**
 * Alur masuk: kirim form lewat fetch (JSON), tampilkan loading, centang, atau silang.
 * Bila respons tidak terduga, jatuh kembali ke submit native agar perilaku Fortify tetap utuh.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('loginFlow', ({ redirectUrl = '/dashboard' } = {}) => ({
        status: 'idle',
        title: '',
        subtitle: '',
        fieldErrors: { email: '', password: '' },
        redirectUrl,

        setStatus(status, title = '', subtitle = '') {
            this.status = status;
            this.title = title;
            this.subtitle = subtitle;
        },

        async submit(event) {
            if (this.status !== 'idle') {
                return;
            }

            const form = event.target;
            this.fieldErrors = { email: '', password: '' };
            this.setStatus('loading', 'Memverifikasi akun...');

            const minimumSpinner = new Promise((resolve) => setTimeout(resolve, 600));

            try {
                const [response] = await Promise.all([
                    fetch(form.action, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: new FormData(form),
                        credentials: 'same-origin',
                    }),
                    minimumSpinner,
                ]);

                if (response.ok) {
                    const data = await response.json().catch(() => ({}));
                    const target = data.two_factor === true ? '/two-factor-challenge' : this.redirectUrl;

                    this.setStatus('success', 'Login Berhasil', 'Mengalihkan ke Dashboard...');
                    setTimeout(() => {
                        window.location.href = target;
                    }, 750);

                    return;
                }

                if (response.status === 422 || response.status === 429) {
                    const data = await response.json().catch(() => ({}));
                    const errors = data.errors ?? {};

                    this.fieldErrors = {
                        email: errors.email?.[0] ?? (response.status === 429 ? data.message ?? '' : ''),
                        password: errors.password?.[0] ?? '',
                    };

                    this.setStatus(
                        'error',
                        response.status === 429 ? 'Terlalu Banyak Percobaan' : 'Kata Sandi atau Email Salah',
                    );

                    setTimeout(() => {
                        this.setStatus('idle');
                        document.getElementById('password')?.focus();
                    }, 1300);

                    return;
                }
            } catch (error) {
                // Jatuh ke submit native di bawah.
            }

            form.submit();
        },
    }));
});

/**
 * Kalender grid rentang tanggal untuk filter periode "Custom" di dashboard.
 * Menyinkronkan pilihan ke properti Livewire lewat $wire.set saat tombol "Terapkan" ditekan.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('periodCalendar', (initialStart = '', initialEnd = '') => ({
        open: false,
        start: initialStart || '',
        end: initialEnd || '',
        hover: '',
        picking: 'start',
        cursor: (initialStart || new Date().toISOString().slice(0, 10)).slice(0, 7),

        get year() {
            return Number(this.cursor.slice(0, 4));
        },

        get month() {
            return Number(this.cursor.slice(5, 7));
        },

        get monthLabel() {
            return new Date(this.year, this.month - 1, 1)
                .toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
        },

        get label() {
            const fmt = (iso) => iso.split('-').reverse().join('/');

            if (! this.start) {
                return 'Pilih rentang tanggal';
            }

            return this.end
                ? `${fmt(this.start)} — ${fmt(this.end)}`
                : `${fmt(this.start)} — pilih akhir`;
        },

        get cells() {
            const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            const daysInMonth = new Date(this.year, this.month, 0).getDate();
            const lead = new Date(this.year, this.month - 1, 1).getDay();
            const cells = [];

            for (let i = lead; i > 0; i -= 1) {
                const d = new Date(this.year, this.month - 1, 1 - i);
                cells.push({ key: 'lead-' + i, day: d.getDate(), date: iso(d), inMonth: false });
            }

            for (let day = 1; day <= daysInMonth; day += 1) {
                const d = new Date(this.year, this.month - 1, day);
                cells.push({ key: iso(d), day, date: iso(d), inMonth: true });
            }

            let tail = 1;
            while (cells.length % 7 !== 0) {
                const d = new Date(this.year, this.month, tail);
                cells.push({ key: 'tail-' + tail, day: d.getDate(), date: iso(d), inMonth: false });
                tail += 1;
            }

            return cells;
        },

        shiftMonth(step) {
            const d = new Date(this.year, this.month - 1 + step, 1);
            this.cursor = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
        },

        isEndpoint(date) {
            return date === this.start || date === this.end;
        },

        inRange(date) {
            if (! this.start) {
                return false;
            }

            const end = this.end || (this.picking === 'end' ? this.hover : '');

            return end !== '' && date > this.start && date < end;
        },

        pick(date) {
            if (this.picking === 'start' || ! this.start || date < this.start) {
                this.start = date;
                this.end = '';
                this.picking = 'end';

                return;
            }

            this.end = date;
            this.picking = 'start';
        },

        cellClass(cell) {
            if (this.isEndpoint(cell.date)) {
                return 'border-amber-300/40 bg-gradient-to-br from-amber-500 to-orange-500 font-bold text-white shadow-[0_0_14px_rgba(245,158,11,0.45)] cursor-pointer';
            }

            if (this.inRange(cell.date)) {
                return 'border-amber-500/20 bg-amber-500/15 text-amber-100 cursor-pointer';
            }

            return cell.inMonth
                ? 'border-white/[0.06] text-zinc-200 hover:border-amber-500/30 hover:bg-white/[0.08] cursor-pointer'
                : 'border-transparent text-zinc-600 cursor-default';
        },

        quick(days) {
            const end = new Date();
            const start = new Date();
            start.setDate(end.getDate() - (days - 1));
            const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            this.start = iso(start);
            this.end = iso(end);
            this.cursor = this.end.slice(0, 7);
            this.picking = 'start';
        },

        quickMonth() {
            const now = new Date();
            const first = new Date(now.getFullYear(), now.getMonth(), 1);
            const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            this.start = iso(first);
            this.end = iso(now);
            this.cursor = this.end.slice(0, 7);
            this.picking = 'start';
        },

        quick(days) {
            const end = new Date();
            const start = new Date();
            start.setDate(end.getDate() - (days - 1));
            const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            this.start = iso(start);
            this.end = iso(end);
            this.cursor = this.end.slice(0, 7);
            this.picking = 'start';
        },

        quickMonth() {
            const now = new Date();
            const first = new Date(now.getFullYear(), now.getMonth(), 1);
            const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            this.start = iso(first);
            this.end = iso(now);
            this.cursor = this.end.slice(0, 7);
            this.picking = 'start';
        },

        quick(days) {
            const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            const end = new Date();
            const start = new Date();
            start.setDate(end.getDate() - (days - 1));
            this.start = iso(start);
            this.end = iso(end);
            this.cursor = this.end.slice(0, 7);
            this.picking = 'start';
        },

        quickMonth() {
            const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            const now = new Date();
            this.start = iso(new Date(now.getFullYear(), now.getMonth(), 1));
            this.end = iso(now);
            this.cursor = this.end.slice(0, 7);
            this.picking = 'start';
        },

        quick(days) {
            const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            const end = new Date();
            const start = new Date();
            start.setDate(end.getDate() - (days - 1));
            this.start = iso(start);
            this.end = iso(end);
            this.cursor = this.end.slice(0, 7);
            this.picking = 'start';
        },

        quickMonth() {
            const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            const now = new Date();
            this.start = iso(new Date(now.getFullYear(), now.getMonth(), 1));
            this.end = iso(now);
            this.cursor = this.end.slice(0, 7);
            this.picking = 'start';
        },

        apply() {
            if (! this.start) {
                return;
            }

            const end = this.end || this.start;
            this.end = end;
            this.open = false;
            // Satu panggilan server agar KPI + diagram dihitung ulang bersamaan.
            this.$wire.applyCustomRange(this.start, end);
        },
    }));
});

// Setiap tombol submit di form Livewire memicu spinner sebelum permintaan dikirim.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (! (form instanceof HTMLFormElement) || ! form.hasAttribute('wire:submit')) {
        return;
    }

    if (form.hasAttribute('data-no-save-feedback')) {
        return;
    }

    window.dispatchEvent(new CustomEvent('tatakula-saving'));
}, true);
