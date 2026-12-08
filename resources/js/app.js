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
    clinicalPreview.addEventListener('show.bs.modal', ({ relatedTarget }) => {
        const pdf = relatedTarget?.dataset;
        if (!pdf?.pdfPreview) return;
        clinicalPreview.querySelector('.modal-title').textContent = pdf.pdfTitle;
        frame.src = pdf.pdfPreview;
        printLink.href = pdf.pdfPreview;
        downloadLink.href = pdf.pdfDownload;
    });
    clinicalPreview.addEventListener('hidden.bs.modal', () => {
        frame.removeAttribute('src');
        printLink.removeAttribute('href');
        downloadLink.removeAttribute('href');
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

window.Alpine = Alpine;
Alpine.start();
