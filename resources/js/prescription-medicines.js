import $ from './jquery';
import { initializePrescriptionKeyboard } from './prescription-keyboard';
import { initializePrescriptionInstructions } from './prescription-instructions';
import { banglaDosage, initializeMedicineDirections } from './prescription-directions';
import { createPrescriptionPalette } from './prescription-palette';
import { createEmptySearchGuard } from './select2-empty-search';
import {
    initializePrescriptionDosage,
    updatePrescriptionDoseType,
} from './prescription-application-dose';

// Show the saved unit on the row selector, using select when it is blank.
function refreshUnitToggle($row) {
    const value = String($row.find('[name$="[dose]"]').val() || '');
    $row.find('.prescription-unit-toggle').val(value);
    $row.find('.prescription-unit-label').text(value || 'Unit');
}

// Show the count or custom text required by the selected duration mode.
function displayDurationMode($row, unit) {
    const custom = unit === 'custom';
    const hideCount = custom || unit === 'continue';
    $row.find('.prescription-duration-count').prop('hidden', hideCount).prop('disabled', hideCount);
}

// Restore known saved duration formats and leave unmatched legacy text in Custom.
function initializeDuration($row) {
    const duration = String($row.find('.prescription-duration-value').val() || '');
    const interval = duration.match(/^(\d+)\s+(.+)$/);
    const units = {
        day: 'days', days: 'days', 'দিন': 'days',
        week: 'weeks', weeks: 'weeks', 'সপ্তাহ': 'weeks',
        month: 'months', months: 'months', 'মাস': 'months',
        year: 'years', years: 'years', 'বছর': 'years',
    };
    const intervalUnit = interval && units[interval[2].toLowerCase()];
    const count = interval ? Number(interval[1]) : null;
    const structured = intervalUnit && Number.isSafeInteger(count) && count > 0;
    const continuous = duration === 'চলবে';
    const custom = Boolean(duration) && !structured && !continuous;
    let unit = 'days';
    if (custom) unit = 'custom';
    if (continuous) unit = 'continue';
    if (structured) unit = intervalUnit;

    $row.find('.prescription-duration-unit').val(unit);
    displayDurationMode($row, unit);
    $row.find('.prescription-duration-count').val(structured ? interval[1] : '');
}

// Write the selected duration into the existing field used by submission.
function updateDuration($row) {
    const unit = $row.find('.prescription-duration-unit').val();
    const custom = unit === 'custom';
    const continuous = unit === 'continue';
    const count = $row.find('.prescription-duration-count').val();
    displayDurationMode($row, unit);
    if (custom) return;

    const label = $row.find('.prescription-duration-unit option:selected').text();
    const duration = continuous ? 'চলবে' : (count ? count + ' ' + label : '');
    $row.find('.prescription-duration-value').val(duration).trigger('input');
}

// Connect medicine search, Rx rows, the dose/unit controls.
export function initializePrescriptionMedicines() {
    const $editor = $('#prescription-rx-section');
    if (!$editor.length) return;

    const $search = $('#prescription-medicine-search');
    const $rows = $('#prescription-medicines');
    const $template = $('#prescription-medicine-template');
    const $unitPalette = $('#prescription-unit-palette');
    const unitPalette = createPrescriptionPalette($editor, $unitPalette, 'bottom');
    const instructions = initializePrescriptionInstructions($rows);
    const medicineSearch = createEmptySearchGuard($search);
    const unitNames = new Set($unitPalette.find('.prescription-unit-choice').map(function () {
        return $(this).val();
    }).get().filter(Boolean));
    const unitButtons = new Map();
    const rowsByChoice = new Map();
    const optionsByChoice = new Map();
    let nextIndex = 0;
    let $activeUnit = $();
    let unitOptionsRequest = null;
    let unitOptionsLoaded = false;

    // Mark a medicine selected in the search list and search results.
    function selectChoice(choiceId) {
        const selected = $search.val() || [];
        if (!selected.includes(choiceId)) {
            $search.val([...selected, choiceId]).trigger('change.select2');
        }
        syncSearchChecks();
    }

    // Remove a medicine selection from the search list and search results.
    function deselectChoice(choiceId) {
        const selected = ($search.val() || []).filter(value => value !== choiceId);
        $search.val(selected).trigger('change.select2');
        syncSearchChecks();
    }

    // Update the open search results without rebuilding the medicine rows.
    function syncSearchChecks() {
        const picker = $search.data('select2');
        if (!picker) return;

        const selected = new Set($search.val() || []);
        picker.$dropdown.find('.app-prescription-rx-result').each(function () {
            const $result = $(this);
            const checked = selected.has($result.data('choiceId'));
            $result.closest('.select2-results__option')
                .toggleClass('select2-results__option--selected', checked).attr('aria-selected', String(checked));
        });
    }

    // Link a saved or new row to its catalog/manual search choice.
    function registerChoice($row, medicine) {
        const choiceId = String(medicine.id);
        const $existingRows = rowsByChoice.get(choiceId) || $();
        rowsByChoice.set(choiceId, $existingRows.add($row));
        $row.data('choiceId', choiceId);

        if (!optionsByChoice.has(choiceId)) {
            const $option = medicine.element ? $(medicine.element) : $('<option>')
                .val(choiceId).text(medicine.name || medicine.text).appendTo($search);
            optionsByChoice.set(choiceId, $option);
        }
        selectChoice(choiceId);
    }

    // Unlink a removed or renamed row while retaining any other matching rows.
    function detachChoice($row) {
        const choiceId = $row.data('choiceId');
        if (!choiceId) return;

        const $remaining = rowsByChoice.get(choiceId).not($row);
        $row.removeData('choiceId');
        if ($remaining.length) {
            rowsByChoice.set(choiceId, $remaining);
        } else {
            rowsByChoice.delete(choiceId);
            deselectChoice(choiceId);
        }
    }

    // Close the unit choices and clear their active row control.
    function closeUnitPalette() {
        unitPalette.close();
        $activeUnit = $();
    }

    // Add a unit once and mark the currently selected choice.
    function appendUnitChoice(name, selected) {
        if (unitButtons.has(name)) return;

        const active = name === selected;
        const $button = $('<button type="button" class="dropdown-item prescription-unit-choice">')
            .attr({ role: 'menuitemradio', 'aria-checked': String(active) })
            .val(name).text(name || '—').toggleClass('active', active)
            .prop('disabled', name.length > 100 && !active).appendTo($unitPalette);
        unitButtons.set(name, $button);
    }

    // Rebuild unit choices, including any saved label outside the preset list.
    function renderUnitPalette() {
        const selected = String($activeUnit.closest('.prescription-medicine-row').find('[name$="[dose]"]').val() || '');
        $unitPalette.empty();
        unitButtons.clear();
        appendUnitChoice('', selected);
        unitNames.forEach(name => appendUnitChoice(name, selected));
        if (selected) appendUnitChoice(selected, selected);
    }

    // Load additional catalog units once; leave failed requests available for retry.
    function loadUnitOptions(page = 1) {
        if (unitOptionsLoaded || unitOptionsRequest) return;

        $unitPalette.attr('aria-busy', 'true');
        unitOptionsRequest = $.ajax({
            url: $unitPalette.attr('data-url'),
            data: { search: '', page },
            dataType: 'json',
            headers: { Accept: 'application/json' },
            timeout: 15000,
        }).done(data => {
            unitOptionsRequest = null;
            const selected = String($activeUnit.val() || '');
            const open = $unitPalette.hasClass('show');
            data.results.forEach(option => {
                unitNames.add(option.name);
                if (open) appendUnitChoice(option.name, selected);
            });
            if (open) unitPalette.update();
            const more = Boolean(data.pagination?.more) && page < 10;
            unitOptionsLoaded = !more;
            if (more) loadUnitOptions(page + 1);
            else $unitPalette.removeAttr('aria-busy');
        }).fail((_, status) => {
            unitOptionsRequest = null;
            $unitPalette.removeAttr('aria-busy');
            if (status !== 'abort') window.showToast('Extra units could not be loaded. Reopen Unit to retry.', 'error');
        });
    }

    // Open units for the active row.
    function openUnitPalette($button) {
        const alreadyOpen = $activeUnit.is($button) && $unitPalette.hasClass('show');
        closeUnitPalette();
        if (alreadyOpen) return;

        $activeUnit = $button;
        renderUnitPalette();
        unitPalette.open($button);
        loadUnitOptions();
    }

    // Keep the dose menu's label in sync with the text stored for this medicine.
    function initializeFrequency($row) {
        const frequency = String($row.find('.prescription-frequency-value').val() || '');
        const $preset = $row.find('.prescription-dose-preset').filter(function () {
            return String($(this).val()) === frequency;
        }).first();
        const $toggle = $row.find('.prescription-frequency-mode');

        if ($preset.length) {
            $toggle.text($preset.text()).val($preset.val());
        } else if (frequency) {
            $toggle.text('Custom dose').val('custom');
        } else {
            $toggle.text('Dose').val('');
        }
    }

    function attachRow($row, medicine) {
        const generic = medicine.category?.name || '';

        initializeMedicineDirections($row);
        initializeFrequency($row);
        initializeDuration($row);
        refreshUnitToggle($row);
        instructions.initializeRow($row);
        initializePrescriptionDosage($row, medicine);
        if (medicine.id) registerChoice($row, medicine);
        $row.find('.prescription-medicine-generic').text(generic);
    }

    // Reuse a selected medicine row or prepend a new row from the Blade template.
    function addMedicine(medicine) {
        const choiceId = String(medicine.id);
        const $existing = rowsByChoice.get(choiceId);
        if ($existing?.length) return $existing.first().removeClass('is-confirmed');

        if ($rows.children('.prescription-medicine-row').length >= 100) {
            window.showToast('A prescription can contain up to 100 medicines.', 'warning');
            deselectChoice(choiceId);
            return $();
        }

        const $row = $($template.html().replaceAll('__INDEX__', String(nextIndex++)));
        $row.find('[name$="[product_id]"]').val(medicine.manual ? '' : medicine.id);
        $row.find('[name$="[medicine_name]"]').val(medicine.name || medicine.text || '');
        // Defaults are copied once. Editing an existing prescription keeps its own directions.
        $row.find('[name$="[administration_route]"]').val(medicine.administration_route || '');
        $row.find('[name$="[frequency]"]').val(medicine.dosage_en || '');
        $row.find('[name$="[duration]"]').val(medicine.duration || '');
        $row.find('[name$="[directions_bn]"]').val(medicine.dosage_bn || '');
        $row.find('[name$="[instructions]"]').val(medicine.instruction_bn || '');
        $rows.prepend($row);
        attachRow($row, medicine);
        return $row;
    }

    // Remove a row, its widgets after pending instruction saves finish.
    function removeRow($row) {
        if (!instructions.canRemoveRow($row)) return;
        closeUnitPalette();
        $row.find('.select2-hidden-accessible').each(function () { $(this).select2('destroy'); });
        detachChoice($row);
        $row.remove();
    }

    // Remove rows for an unselected search choice, keeping any rows still being saved.
    function removeChoice(choiceId) {
        const $selectedRows = rowsByChoice.get(choiceId);
        $selectedRows?.each(function () { removeRow($(this)); });
        if (rowsByChoice.has(choiceId)) selectChoice(choiceId);
    }

    // Build an escaped medicine search result with its generic and catalog details.
    function medicineResult(medicine) {
        if (!medicine.id) return medicine.text;

        const $result = $('<div class="app-prescription-rx-result">').data('choiceId', String(medicine.id));
        const name = medicine.name || medicine.text;
        const title = [medicine.dosage?.name, name].filter(Boolean).join(': ');
        const generic = medicine.category?.name;
        $('<strong>').text(generic ? title + ' (' + generic + ')' : title).appendTo($result);

        const dosage = medicine.dosage_bn || banglaDosage(medicine.dosage_en) || medicine.dosage_en;
        const details = [dosage, medicine.duration, medicine.instruction_bn]
            .filter(Boolean).join(' · ') || [medicine.supplier?.name, medicine.code].filter(Boolean).join(' · ');
        if (details) $('<small>').text(details).appendTo($result);
        return $result;
    }

    // Close floating controls together before search opens or the editor closes.
    function closeMedicineControls($selects) {
        $selects.select2('close');
        closeUnitPalette();
    }

    // Copy a saved dose into the field on the medicine row.
    function selectDosePreset(event) {
        const $button = $(event.currentTarget);
        const $row = $button.closest('.prescription-medicine-row');

        $row.find('.prescription-frequency-value').val($button.val()).trigger('input');
    }

    // Keep the dose field editable when no saved preset matches the intended direction.
    function selectCustomDose(event) {
        const $row = $(event.currentTarget).closest('.prescription-medicine-row');

        $row.find('.prescription-frequency-mode').text('Custom dose').val('custom');
        $row.find('.prescription-frequency-value').trigger('focus');
    }

    // Unit selection leaves other directions unchanged and moves to Duration.
    function selectUnit(event) {
        const $row = $activeUnit.closest('.prescription-medicine-row');
        const $duration = $row.find('.prescription-duration-count:visible, .prescription-duration-value:visible').first();
        const $focus = $duration.length ? $duration : $row.find('.prescription-duration-unit');
        $row.find('[name$="[dose]"]').val($(event.currentTarget).val()).trigger('input');
        closeUnitPalette();
        $focus.trigger('focus');
    }

    // A manually edited name no longer represents the selected catalog product.
    function detachRenamedMedicine(event) {
        const $row = $(event.currentTarget).closest('.prescription-medicine-row');
        detachChoice($row);
        $row.find('[name$="[product_id]"]').val('');
        $row.find('.prescription-medicine-generic').empty().prop('hidden', true);
    }

    // Keep the Dose label aligned with the row value after a Type change.
    function changeDosageType(event) {
        const $row = $(event.currentTarget).closest('.prescription-medicine-row');
        closeUnitPalette();
        initializeFrequency($row);
        refreshUnitToggle($row);
        updatePrescriptionDoseType($row);
    }

    function confirmMedicine($row) {
        if (!instructions.canRemoveRow($row)) return;
        const invalid = $row.find(':invalid').first().get(0);
        if (invalid) {
            $(invalid).parents('details').prop('open', true);
            invalid.reportValidity();
            return;
        }
        const value = field => String($row.find('[name$="[' + field + ']"]').val() || '').trim();
        const type = $row.find('.prescription-dosage-type option:selected').text();
        const generic = $row.find('.prescription-medicine-generic').text().trim();
        const title = [type && '[' + type + ']', value('medicine_name'), generic && '(' + generic + ')'];
        const route = value('administration_route');
        const unit = value('dose');
        const dose = [value('frequency'), unit && unit + ' করে'].filter(Boolean).join(' ');
        let duration = value('duration');
        if (/^\d+\s+(?:days?|weeks?|months?|years?)$/i.test(duration)) duration = 'For ' + duration;
        const $summary = $row.find('.rx-medicine-summary');
        $summary.find('.rx-medicine-name').text(title.filter(Boolean).join(' '));
        $summary.find('.rx-medicine-route').text(route && ' — ' + route);
        $summary.find('.rx-medicine-schedule').text([dose, duration].filter(Boolean).join(' • '));
        $summary.find('[lang="bn"]').text([value('directions_bn'), value('instructions')].filter(Boolean).join(' — '));
        $row.find('details').prop('open', false);
        $row.addClass('is-confirmed');
    }

    $('#custom-medicine').on('click', () => {
        const $row = addMedicine({
            manual: true,
            name: '',
            dosage: { name: 'Eye Drop' },
            administration_route: 'BE/OU',
            dosage_en: '1 drop 4 times daily',
            duration: '7 days',
            instruction_bn: 'চোখ পরিষ্কার করে ফোঁটা দিন',
        });
        $row.find('[name$="[medicine_name]"]').trigger('focus');
    });
    $rows.on('click', '.rx-confirm', function () {
        confirmMedicine($(this).closest('.prescription-medicine-row'));
    });
    $rows.on('click', '.rx-edit', function () {
        $(this).closest('.prescription-medicine-row').removeClass('is-confirmed')
            .find('[name$="[medicine_name]"]').trigger('focus');
    });

    // Restore saved rows before connecting the shared medicine search.
    $rows.children('.prescription-medicine-row').each(function () {
        const $row = $(this);
        const name = $row.find('[name$="[medicine_name]"]').attr('name');
        const index = name.match(/^medicines\[(\d+)\]/);
        if (index) nextIndex = Math.max(nextIndex, Number(index[1]) + 1);

        const productId = $row.find('[name$="[product_id]"]').val();
        const medicineName = $row.find('[name$="[medicine_name]"]').val();
        attachRow($row, {
            id: productId || 'manual:' + medicineName,
            name: medicineName,
            manual: !productId,
            category: { name: $row.find('.prescription-medicine-generic').text().trim() },
        });
        if (medicineName && !$row.find('.is-invalid, .invalid-feedback.d-block').length) confirmMedicine($row);
    });

    $search.select2({
        width: '100%',
        placeholder: 'Click or search medicine (Brand / Generic)...',
        closeOnSelect: true,
        tags: true,
        minimumInputLength: 0,
        maximumInputLength: 255,
        dropdownCssClass: 'rx-medicine-results',
        templateResult: medicineResult,
        templateSelection: medicine => medicine.name || medicine.text,
        // Offer a typed medicine only after the current search finishes with no matches.
        createTag(params) {
            const name = String(params.term || '').trim();
            if (!medicineSearch.canCreate(name)) return null;
            return { id: 'manual:' + name, text: name, name, manual: true, newTag: true };
        },
        ajax: {
            url: $search.attr('data-url'),
            dataType: 'json',
            delay: 250,
            timeout: 15000,
            // Track this search so an older response cannot enable a new manual item.
            data(params) {
                medicineSearch.begin(params);
                return { search: String(params.term || '').trim().slice(0, 80), page: params.page || 1 };
            },
            // Ignore stale responses and retain catalog pagination.
            processResults(data, params) {
                if (!medicineSearch.complete(params, data.results.length, data.pagination?.more)) {
                    return { results: [], pagination: { more: false } };
                }
                return {
                    results: data.results.map(medicine => this._normalizeItem({ ...medicine, text: medicine.name })),
                    pagination: data.pagination,
                };
            },
        },
    });
    medicineSearch.bindSearch();

    $search.on('select2:select.prescription', event => {
        $search.select2('close');
        const $row = addMedicine(event.params.data);
        $row.find('.prescription-frequency-value').trigger('focus');
    });
    $search.on('select2:unselect.prescription', event => removeChoice(String(event.params.data.id)));
    $search.on('select2:opening.prescription', () => closeMedicineControls($rows.find('select.select2-hidden-accessible')));
    $('#prescription-form').on('submit.prescriptionInstruction', instructions.preventWhileSaving);

    // A selected dose preset fills the same field used by manual directions.
    $rows.on('click.prescription', '.prescription-dose-preset', selectDosePreset);
    $rows.on('click.prescription', '.prescription-custom-dose', selectCustomDose);
    unitPalette.bindToggle($rows, '.prescription-unit-toggle', openUnitPalette);

    // Select a unit without disturbing the row's dose, duration or instruction values.
    $unitPalette.on('click.prescriptionUnit', '.prescription-unit-choice', selectUnit);
    $rows.on('input.prescription change.prescription',
        '.prescription-duration-count, .prescription-duration-unit', function () {
            updateDuration($(this).closest('.prescription-medicine-row'));
        });
    $rows.on('change', '.prescription-duration-value', function () {
        initializeDuration($(this).closest('.prescription-medicine-row'));
    });
    // Update only the editor affected by a field; keep dose choices synchronized.
    $rows.on('input.prescription change.prescription', '[name$="[medicine_name]"]', detachRenamedMedicine);
    $rows.on('input.prescription change.prescription', '[name$="[dose]"]', function () {
        refreshUnitToggle($(this).closest('.prescription-medicine-row'));
    });
    $rows.on('input.prescription change.prescription', '[name$="[frequency]"]', function () {
        initializeFrequency($(this).closest('.prescription-medicine-row'));
    });
    $rows.on('input.prescription change.prescription', '.prescription-dosage-type', changeDosageType);
    $rows.on('click.prescription', '.prescription-medicine-remove', function () {
        removeRow($(this).closest('.prescription-medicine-row'));
    });

    initializePrescriptionKeyboard($editor, $search, $rows);
}
