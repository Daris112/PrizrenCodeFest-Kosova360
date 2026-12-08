import Chart from 'chart.js/auto';

const filterForm = document.querySelector('[data-analytics-filter-form]');
filterForm?.addEventListener('submit', (event) => {
    const button = event.currentTarget.querySelector('[type="submit"]');
    if (!button || button.disabled) return;
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.querySelector('[data-filter-submit-label]').hidden = true;
    button.querySelector('[data-filter-loading-label]').hidden = false;
});

document.querySelectorAll('[data-period-days]').forEach((button) => {
    button.addEventListener('click', () => {
        const form = document.querySelector('[data-analytics-filter-form]');
        const fromInput = form?.querySelector('input[name=from]');
        const toInput = form?.querySelector('input[name=to]');
        if (!(fromInput instanceof HTMLInputElement) || !(toInput instanceof HTMLInputElement)) return;
        const end = new Date(`${toInput.value || new Date().toISOString().slice(0, 10)}T12:00:00`);
        const start = new Date(end);
        start.setDate(start.getDate() - Number(button.dataset.periodDays) + 1);
        const localDate = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
        fromInput.value = localDate(start);
        toInput.value = localDate(end);
        form.requestSubmit();
    });
});

const payloadElement = document.querySelector('[data-analytics-payload]');
if (payloadElement instanceof HTMLScriptElement) {
    const payload = JSON.parse(payloadElement.textContent || '{}');
    const styles = getComputedStyle(document.documentElement);
    const getColor = (name) => styles.getPropertyValue(`--pc-${name}`).trim();
    const colors = ['brand-primary', 'brand-accent', 'brand-secondary', 'brand-deep', 'success', 'warning', 'danger'].map(getColor);
    const withAlpha = (color, alpha) => {
        const hex = color.replace('#', '');
        const rgb = [0, 2, 4].map((offset) => Number.parseInt(hex.slice(offset, offset + 2), 16));
        return `rgba(${rgb.join(', ')}, ${alpha})`;
    };
    const gridColor = withAlpha(getColor('border'), 0.7);
    const formatDate = (value, options = { month: 'short', day: 'numeric' }) => new Intl.DateTimeFormat(document.documentElement.lang, options).format(new Date(`${value}T12:00:00`));
    Chart.defaults.color = getColor('text-secondary');
    Chart.defaults.font.family = 'Manrope, ui-sans-serif, system-ui, sans-serif';
    Chart.defaults.font.size = 11;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxWidth = 8;
    Chart.defaults.plugins.tooltip.padding = 10;

    const trendCanvas = document.querySelector('[data-chart-trend]');
    if (trendCanvas instanceof HTMLCanvasElement && payload.hasPeriodData && payload.daily?.length) {
        new Chart(trendCanvas, {
            type: 'line',
            data: { labels: payload.daily.map((point) => point.day), datasets: [
                ...(payload.scope !== 'police' ? [{ label: payload.labels.community, data: payload.daily.map((point) => point.community), borderColor: colors[0], backgroundColor: withAlpha(colors[0], 0.1), fill: true, tension: 0.32, borderWidth: 2, pointRadius: 0 }] : []),
                ...(payload.scope !== 'community' ? [{ label: payload.labels.police, data: payload.daily.map((point) => point.police), borderColor: colors[2], backgroundColor: withAlpha(colors[2], 0.08), fill: true, tension: 0.32, borderWidth: 2, pointRadius: 0 }] : []),
                { label: payload.labels.resolved, data: payload.daily.map((point) => point.resolved), borderColor: colors[4], backgroundColor: 'transparent', borderDash: [5, 4], fill: false, tension: 0.25, borderWidth: 2, pointRadius: 0 },
            ] },
            options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { tooltip: { callbacks: { title: (items) => items.length ? formatDate(items[0].label, { dateStyle: 'full' }) : '' } } }, scales: {
                x: { grid: { display: false }, ticks: { maxTicksLimit: 7, maxRotation: 0, callback: function (value) { const label = this.getLabelForValue(value); return label ? formatDate(label) : ''; } }, title: { display: true, text: payload.labels.date, color: getColor('text-muted') } },
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: gridColor }, title: { display: true, text: payload.labels.reports, color: getColor('text-muted') } },
            } },
        });
    }

    const statusCanvas = document.querySelector('[data-chart-status]');
    if (statusCanvas instanceof HTMLCanvasElement && payload.statuses?.length) {
        new Chart(statusCanvas, { type: 'doughnut', data: { labels: payload.statuses.map((status) => status.label), datasets: [{ data: payload.statuses.map((status) => status.total), backgroundColor: colors, borderColor: '#fff', borderWidth: 3, hoverOffset: 4 }] }, options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { display: false }, tooltip: { callbacks: { label: (item) => `${item.label}: ${item.formattedValue} (${payload.total ? Math.round(item.raw / payload.total * 100) : 0}%)` } } } } });
    }

    const categoryCanvas = document.querySelector('[data-chart-categories]');
    if (categoryCanvas instanceof HTMLCanvasElement && payload.categories?.length) {
        new Chart(categoryCanvas, { type: 'bar', data: { labels: payload.categories.map((category) => category.category), datasets: [{ label: payload.labels.reports, data: payload.categories.map((category) => category.total), backgroundColor: colors[1], borderRadius: 4, maxBarThickness: 24 }] }, options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: gridColor }, title: { display: true, text: payload.labels.reports, color: getColor('text-muted') } }, y: { grid: { display: false }, ticks: { autoSkip: false } } } } });
    }

    const municipalityCanvas = document.querySelector('[data-chart-municipalities]');
    const municipalitySearch = document.querySelector('[data-municipality-search]');
    const municipalitySort = document.querySelector('[data-municipality-sort]');
    const municipalityBody = document.querySelector('[data-municipality-rows]');
    if (municipalityCanvas instanceof HTMLCanvasElement && payload.municipalities?.length && municipalityBody) {
        const chart = new Chart(municipalityCanvas, { type: 'bar', data: { labels: [], datasets: [{ label: payload.labels.periodReports, data: [], backgroundColor: colors[0], borderRadius: 4, maxBarThickness: 18 }] }, options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: gridColor }, title: { display: true, text: payload.labels.reports, color: getColor('text-muted') } }, y: { grid: { display: false }, ticks: { autoSkip: false, font: { size: 10 } }, title: { display: true, text: payload.labels.municipality, color: getColor('text-muted') } } } } });
        const rows = [...municipalityBody.querySelectorAll('tr')];
        const pageStatus = document.querySelector('[data-municipality-page-status]');
        const emptyState = document.querySelector('[data-municipality-empty]');
        const chartWrap = document.querySelector('[data-municipality-chart-wrap]');
        const previous = document.querySelector('[data-municipality-prev]');
        const next = document.querySelector('[data-municipality-next]');
        let page = 1;
        const pageSize = 10;
        const render = () => {
            const query = municipalitySearch?.value.trim().toLocaleLowerCase() || '';
            const key = municipalitySort?.value || 'period';
            const filtered = [...payload.municipalities].filter((row) => row.name.toLocaleLowerCase().includes(query)).sort((a, b) => Number(b[key] ?? -1) - Number(a[key] ?? -1));
            const pageCount = Math.max(1, Math.ceil(filtered.length / pageSize));
            page = Math.min(page, pageCount);
            const visible = new Set(filtered.slice((page - 1) * pageSize, page * pageSize).map((row) => String(row.id)));
            const rowMap = new Map(rows.map((row) => [row.dataset.municipalityId, row]));
            [...filtered, ...payload.municipalities.filter((row) => !filtered.some((item) => item.id === row.id))].forEach((item) => {
                const row = rowMap.get(String(item.id));
                if (row) { row.hidden = !visible.has(String(item.id)); municipalityBody.append(row); }
            });
            chart.data.labels = filtered.map((row) => row.name);
            chart.data.datasets[0].data = filtered.map((row) => row[key] ?? 0);
            chart.data.datasets[0].label = key === 'resolution_rate' ? payload.labels.resolution_rate : (key === 'pending' ? payload.labels.pending : payload.labels.periodReports);
            municipalityCanvas.parentElement.style.height = `${Math.max(240, filtered.length * 26)}px`;
            chart.update();
            if (emptyState) emptyState.hidden = filtered.length !== 0;
            if (chartWrap) chartWrap.hidden = filtered.length === 0;
            if (pageStatus) {
                const from = filtered.length ? (page - 1) * pageSize + 1 : 0;
                pageStatus.textContent = pageStatus.dataset.template.replace('__FROM__', String(from)).replace('__TO__', String(Math.min(page * pageSize, filtered.length))).replace('__TOTAL__', String(filtered.length));
            }
            if (previous) previous.disabled = page <= 1;
            if (next) next.disabled = page >= pageCount;
        };
        municipalitySearch?.addEventListener('input', () => { page = 1; render(); });
        municipalitySort?.addEventListener('change', () => { page = 1; render(); });
        previous?.addEventListener('click', () => { page -= 1; render(); });
        next?.addEventListener('click', () => { page += 1; render(); });
        render();
    }
}

const insightButton = document.querySelector('[data-analytics-insight-button]');
const insightOutput = document.querySelector('[data-analytics-insight]');
if (insightButton && insightOutput) {
    insightButton.addEventListener('click', async () => {
        const loadingLabel = insightButton.querySelector('[data-ai-loading-label]');
        const submitLabel = insightButton.querySelector('[data-ai-submit-label]');
        insightButton.disabled = true;
        insightButton.setAttribute('aria-busy', 'true');
        if (submitLabel) submitLabel.hidden = true;
        if (loadingLabel) loadingLabel.hidden = false;
        insightOutput.dataset.state = 'loading';
        insightOutput.textContent = insightOutput.dataset.loadingText;
        try {
            const requestData = { from: insightButton.dataset.from, to: insightButton.dataset.to };
            if (insightButton.dataset.municipalityId) requestData.municipality_id = insightButton.dataset.municipalityId;
            const response = await fetch(insightButton.dataset.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': insightButton.dataset.csrf }, body: JSON.stringify(requestData) });
            const data = await response.json();
            if (!response.ok) throw new Error(insightOutput.dataset.errorText);
            insightOutput.textContent = typeof data.insight === 'string' ? data.insight : insightOutput.dataset.unavailableText;
            insightOutput.dataset.state = data.insight ? 'complete' : 'empty';
            const generatedAt = document.querySelector('[data-analytics-insight-time]');
            if (generatedAt && data.generated_at) {
                generatedAt.textContent = `${generatedAt.dataset.label} ${new Intl.DateTimeFormat(document.documentElement.lang, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(data.generated_at))}`;
                generatedAt.hidden = false;
            }
        } catch {
            insightOutput.textContent = insightOutput.dataset.errorText;
            insightOutput.dataset.state = 'error';
        } finally {
            insightButton.disabled = false;
            insightButton.removeAttribute('aria-busy');
            if (submitLabel) submitLabel.hidden = false;
            if (loadingLabel) loadingLabel.hidden = true;
        }
    });
}
