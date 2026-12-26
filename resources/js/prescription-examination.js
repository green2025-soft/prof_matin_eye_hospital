import $ from './jquery';

export function initializePrescriptionExamination() {
    const $search = $('#measurement-search');
    $search.select2({
        width: '100%',
        placeholder: 'Click or search VA / IOP / BP...',
        dropdownCssClass: 'rx-measurement-options',
    });
    $search.on('select2:select', event => {
        const key = event.params.data.id;
        $search.val(null).trigger('change');
        const $row = $('.rx-measurement[data-key="' + key + '"]');
        $row.prop('hidden', false).removeClass('is-confirmed').find('input').trigger('focus');
    });
}
