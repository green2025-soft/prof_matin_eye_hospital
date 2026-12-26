import $ from './jquery';
import 'bootstrap';
import { initializePrescriptionPickers } from './prescription-picker';
import { initializePrescriptionMedicines } from './prescription-medicines';
import { initializePrescriptionClinicalItems } from './prescription-clinical-items';
import { initializePrescriptionExamination } from './prescription-examination';
import './prescription-print';
import './prescription-settings';

// Keep Select2's compact header search hint visible after choices change.
function initializeHeaderSearches() {
    $('.app-prescription-search select[multiple]').each(function () {
        const $select = $(this);
        const picker = $select.data('select2');
        const placeholder = picker.options.get('placeholder');
        const $input = picker.$container.find('.select2-search__field');

        // Select2 clears this hint when a multiple selection changes.
        function restorePlaceholder() {
            $input.attr('placeholder', placeholder);
        }

        picker.on('selection:update', restorePlaceholder);
        restorePlaceholder();
    });
}

// Open the editor containing the invalid field.
function revealField(field) {
    $(field).parents('details').prop('open', true);
    $(field).closest('.app-prescription-clinical-item').addClass('is-editing');
    $(field).closest('.is-confirmed').removeClass('is-confirmed');

    field.scrollIntoView({ block: 'center' });
}

// Confirming a value only changes its presentation. The named field stays in the form.
function initializeEntries() {
    $('.rx-entry').each(function () {
        const $row = $(this);
        const $field = $row.find('input, textarea');
        const $summary = $('<span class="rx-summary">').insertBefore($row.find('.rx-confirm'));

        function confirm() {
            const value = $field.val().trim();
            $summary.text(value);
            $row.toggleClass('is-confirmed', Boolean(value));
        }

        $row.find('.rx-confirm').on('click', confirm);
        $row.find('.rx-edit').on('click', () => {
            $row.removeClass('is-confirmed');
            $field.trigger('focus');
        });
        $row.find('.rx-delete').on('click', () => {
            $row.find('[data-datepicker]').get(0)?._flatpickr?.clear(false);
            $field.val('').trigger('change');
            confirm();
            $row.filter('.rx-measurement').prop('hidden', true);
        });
        $field.on('keydown', event => {
            if (event.key !== 'Enter' || event.shiftKey || event.originalEvent?.isComposing) return;
            event.preventDefault();
            confirm();
        });
        confirm();
    });
}

// Initialize the prescription editor once its own form is present.
$(function initializePrescriptionForm() {
    if (!$('#prescription-form').length) return;

    initializePrescriptionPickers();
    initializePrescriptionMedicines();
    initializeEntries();
    initializePrescriptionClinicalItems();
    initializePrescriptionExamination();
    initializeHeaderSearches();

    const form = document.getElementById('prescription-form');
    form.addEventListener('invalid', event => {
        if (event.target === form.querySelector(':invalid')) revealField(event.target);
    }, true);

    const error = form.querySelector('.is-invalid, .invalid-feedback.d-block');
    if (error) revealField(error);
});
