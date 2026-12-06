import $ from 'jquery';
import { Dropdown } from 'bootstrap';
import 'bootstrap-select/dist/css/bootstrap-select.min.css';

export async function initCatalogPickers() {
    window.Dropdown = Dropdown;
    window.jQuery = $;
    await import('bootstrap-select/dist/js/bootstrap-select.js');

    const selects = $('[data-catalog-picker]');
    // Bootstrap Select copies classes from the native select to its wrapper.
    selects.removeClass('form-select');
    selects.selectpicker({
        liveSearch: true,
        liveSearchNormalize: true,
        liveSearchPlaceholder: 'Buscar por nombre',
        noneResultsText: 'No se encontraron coincidencias',
        style: 'btn-light',
        size: 7,
    });

    document.addEventListener('catalog:updated', ({ target }) => {
        const picker = $(target);
        picker.selectpicker('refresh');
        picker.closest('.bootstrap-select').find('button.dropdown-toggle').trigger('focus');
    });
}
