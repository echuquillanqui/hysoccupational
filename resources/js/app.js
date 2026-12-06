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

window.Alpine = Alpine;
Alpine.start();
