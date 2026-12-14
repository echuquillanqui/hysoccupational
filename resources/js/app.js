import './bootstrap';
import Alpine from 'alpinejs';
import { Modal } from 'bootstrap';
import toastr from 'toastr';
import Swal from 'sweetalert2';
import 'toastr/build/toastr.min.css';
import 'sweetalert2/dist/sweetalert2.min.css';
import '@fortawesome/fontawesome-free/css/fontawesome.min.css';
import '@fortawesome/fontawesome-free/css/solid.min.css';

if (document.querySelector('[data-catalog-picker]')) {
    import('./catalog-pickers').then(({ initCatalogPickers }) => initCatalogPickers());
}

toastr.options.escapeHtml = true;
toastr.options.closeButton = true;
toastr.options.progressBar = true;
toastr.options.timeOut = 4200;
window.toastr = toastr;
window.Swal = Swal;

const clinicalPreview = document.querySelector('#clinical-pdf-preview');
if (clinicalPreview) {
    const frame = clinicalPreview.querySelector('[data-pdf-frame]');
    const printLink = clinicalPreview.querySelector('[data-pdf-open]');
    const downloadLink = clinicalPreview.querySelector('[data-pdf-save]');
    const tabs = clinicalPreview.querySelector('[data-pdf-tabs-nav]');
    const showDocument = (documentItem, title = documentItem.label) => {
        clinicalPreview.querySelector('.modal-title').textContent = title;
        frame.src = documentItem.preview;
        printLink.href = documentItem.preview;
        downloadLink.href = documentItem.download;
    };
    clinicalPreview.addEventListener('show.bs.modal', async ({ relatedTarget }) => {
        const pdf = relatedTarget?.dataset;
        tabs.replaceChildren();
        tabs.hidden = true;
        if (pdf?.pdfTabs) {
            clinicalPreview.querySelector('.modal-title').textContent = 'Cargando documentos…';
            frame.removeAttribute('src');
            printLink.removeAttribute('href');
            downloadLink.removeAttribute('href');
            try {
                const response = await fetch(pdf.pdfTabs, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('No se pudieron cargar los documentos.');
                const documents = (await response.json()).documents ?? [];
                tabs.hidden = documents.length < 2;
                documents.forEach((documentItem, index) => {
                    const button = window.document.createElement('button');
                    button.type = 'button';
                    button.className = `nav-link text-nowrap ${index === 0 ? 'active' : ''}`;
                    button.textContent = documentItem.label;
                    button.addEventListener('click', () => {
                        tabs.querySelectorAll('.nav-link').forEach(tab => tab.classList.remove('active'));
                        button.classList.add('active');
                        showDocument(documentItem, `${documentItem.label} · ${pdf.pdfTitle.replace('Documentos clínicos · ', '')}`);
                    });
                    tabs.append(button);
                });
                if (documents[0]) showDocument(documents[0], `${documents[0].label} · ${pdf.pdfTitle.replace('Documentos clínicos · ', '')}`);
            } catch (error) {
                clinicalPreview.querySelector('.modal-title').textContent = 'No se pudo abrir la vista previa';
                toastr.error(error.message);
            }
            return;
        }
        if (pdf?.pdfPreview) showDocument({ preview: pdf.pdfPreview, download: pdf.pdfDownload }, pdf.pdfTitle);
    });
    clinicalPreview.addEventListener('hidden.bs.modal', () => {
        frame.removeAttribute('src');
        printLink.removeAttribute('href');
        downloadLink.removeAttribute('href');
        tabs.replaceChildren();
        tabs.hidden = true;
    });
}

const invalidModal = document.querySelector('[data-show-modal]');
if (invalidModal) Modal.getOrCreateInstance(invalidModal).show();

const auditModal = document.querySelector('#audit-detail-modal');
if (auditModal) {
    document.querySelectorAll('[data-audit-detail]').forEach((button) => button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            const response = await fetch(button.dataset.auditDetail, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('No se pudo cargar el detalle de auditoría.');
            const data = await response.json();
            auditModal.querySelector('[data-audit-before]').textContent = JSON.stringify(data.old_values ?? {}, null, 2);
            auditModal.querySelector('[data-audit-after]').textContent = JSON.stringify(data.new_values ?? {}, null, 2);
            auditModal.querySelector('[data-audit-meta]').textContent = `${data.url} · ${data.user_agent || 'Navegador no identificado'}`;
            Modal.getOrCreateInstance(auditModal).show();
        } catch (error) {
            toastr.error(error.message);
        } finally {
            button.disabled = false;
        }
    }));
}

document.querySelectorAll('[data-support-history]').forEach((details) => {
    const showLabel = details.querySelector('[data-history-show]');
    const hideLabel = details.querySelector('[data-history-hide]');
    const syncLabel = () => {
        showLabel.classList.toggle('d-none', details.open);
        hideLabel.classList.toggle('d-none', !details.open);
    };
    details.addEventListener('toggle', syncLabel);
    syncLabel();
});

document.querySelectorAll('[data-toast-success]').forEach((element) => {
    toastr.success(element.textContent.trim());
});
document.querySelectorAll('[data-toast-warning]').forEach((element) => {
    toastr.warning(element.textContent.trim());
});

document.querySelectorAll('form[data-confirm-logout], form[data-confirm-action]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const result = await Swal.fire({
            title: form.dataset.confirmAction ?? '¿Cerrar sesión?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: form.dataset.confirmLabel ?? (form.dataset.confirmAction ? 'Eliminar' : 'Cerrar sesión'),
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#1d315c',
        });
        if (result.isConfirmed) form.submit();
    });
});

const accountChart = document.querySelector('[data-account-chart]');
if (accountChart) {
    const rows = JSON.parse(accountChart.dataset.accountChart);
    import('chart.js/auto').then(({ default: Chart }) => new Chart(accountChart, {
        type: 'bar',
        data: {
            labels: rows.map((row) => row.month),
            datasets: [{
                label: 'Cuentas registradas',
                data: rows.map((row) => row.count),
                backgroundColor: '#27b2dc',
                borderRadius: 6,
            }],
        },
        options: { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
    }));
}

const sigCharts = document.querySelectorAll('[data-sig-trend], [data-sig-doughnut], [data-sig-bars]');
if (sigCharts.length) {
    import('chart.js/auto').then(({ default: Chart }) => {
        sigCharts.forEach((canvas) => {
            const common = { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } };
            if (canvas.dataset.sigTrend) {
                const rows = JSON.parse(canvas.dataset.sigTrend);
                new Chart(canvas, { type: 'line', data: { labels: rows.map((row) => row.label), datasets: [
                    { label: 'Órdenes', data: rows.map((row) => row.orders), borderColor: '#4f63f6', backgroundColor: 'rgba(79,99,246,.16)', fill: true, tension: .3 },
                    { label: 'Finalizadas', data: rows.map((row) => row.completed), borderColor: '#16a36a', backgroundColor: 'rgba(22,163,106,.12)', fill: true, tension: .3 },
                ] }, options: { ...common, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
            } else if (canvas.dataset.sigDoughnut) {
                const rows = JSON.parse(canvas.dataset.sigDoughnut);
                new Chart(canvas, { type: 'doughnut', data: { labels: rows.map((row) => row.label), datasets: [{ data: rows.map((row) => row.value), backgroundColor: ['#4f63f6', '#16a36a', '#f0a020', '#e45454', '#27b2dc'] }] }, options: common });
            } else {
                const rows = JSON.parse(canvas.dataset.sigBars);
                new Chart(canvas, { type: 'bar', data: { labels: rows.map((row) => row.label), datasets: [{ label: canvas.dataset.chartLabel, data: rows.map((row) => row.value), backgroundColor: '#4f63f6', borderRadius: 5 }] }, options: { ...common, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } } });
            }
        });
    });
}

document.querySelectorAll('[data-management-chart]').forEach((canvas) => {
    const report = JSON.parse(canvas.dataset.managementChart);
    import('chart.js/auto').then(({ default: Chart }) => new Chart(canvas, {
        type: report.type,
        data: { labels: report.rows.map((row) => row.label), datasets: [{ label: report.label, data: report.rows.map((row) => row.value), backgroundColor: report.type === 'line' ? 'rgba(79,99,246,.18)' : ['#4f63f6','#16a36a','#f0a020','#e45454','#27b2dc','#845ec2','#d65db1','#ff9671','#008f7a','#2c73d2'], borderColor: '#4f63f6', borderWidth: 2, fill: report.type === 'line', tension: .3 }] },
        options: { responsive: true, maintainAspectRatio: false, indexAxis: report.type === 'bar' ? 'y' : 'x', plugins: { legend: { display: report.type !== 'bar', position: 'bottom' } }, scales: report.type === 'doughnut' ? {} : { y: { beginAtZero: true }, x: { beginAtZero: true } } },
    }));
});

Alpine.data('managementReportBuilder', (catalog, preset, previewUrl, csrf) => ({
    catalog, form: { ...preset }, rows: [], total: 0, metricLabel: '', loading: false, chart: null, timer: null,
    init() {
        this.$watch('form', () => { clearTimeout(this.timer); this.timer = setTimeout(() => this.preview(), 350) }, { deep: true });
        this.preview();
    },
    sourceChanged() {
        this.form.dimension = Object.keys(this.catalog[this.form.source].dimensions)[0];
        this.form.metric = Object.keys(this.catalog[this.form.source].metrics)[0];
    },
    load(definition) { this.form = { ...preset, ...definition }; window.scrollTo({ top: 0, behavior: 'smooth' }); },
    async preview() {
        this.loading = true;
        try {
            const response = await fetch(previewUrl, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(this.form) });
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors ?? {}).flat()[0] ?? 'No se pudo generar el reporte.');
            this.rows = data.rows; this.total = data.total; this.metricLabel = data.metric_label;
            await this.draw();
        } catch (error) { toastr.error(error.message); }
        finally { this.loading = false; }
    },
    async draw() {
        const { default: Chart } = await import('chart.js/auto');
        this.chart?.destroy();
        Chart.getChart(this.$refs.chart)?.destroy();
        const palette = ['#4f63f6','#16a36a','#f0a020','#e45454','#27b2dc','#845ec2','#d65db1','#ff9671','#008f7a','#2c73d2'];
        this.chart = new Chart(this.$refs.chart, { type: this.form.chart_type, data: { labels: this.rows.map(row => row.label), datasets: [{ label: this.metricLabel, data: this.rows.map(row => row.value), backgroundColor: this.form.chart_type === 'line' ? 'rgba(79,99,246,.18)' : palette, borderColor: '#4f63f6', borderWidth: 2, fill: this.form.chart_type === 'line', tension: .3 }] }, options: { responsive: true, maintainAspectRatio: false, indexAxis: this.form.chart_type === 'bar' ? 'y' : 'x', plugins: { legend: { display: this.form.chart_type !== 'bar', position: 'bottom' } }, scales: this.form.chart_type === 'doughnut' ? {} : { y: { beginAtZero: true }, x: { beginAtZero: true } } } });
    },
}));

window.Alpine = Alpine;
Alpine.start();
