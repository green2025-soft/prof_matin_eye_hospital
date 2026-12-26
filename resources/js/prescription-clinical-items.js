import $ from './jquery';

// Read the selected preset names in their displayed order.
function selectedNames($value) {
    return String($value.val() || '').split(/\r?\n/).map(name => name.trim()).filter(Boolean);
}

// Cache the editable fields belonging to one clinical item.
function rowControls($element) {
    return {
        $element,
        $name: $element.find('input[name$="[name]"]'),
        $input: $element.find('.rx-item-name'),
    };
}

// Only the finding is editable. Keep the eye and examination area in the saved name.
function prepareFinding(row) {
    const match = row.$name.val().match(/^(OD|OS) (Eyelids|Conjunctiva|Cornea|Lens|Fundus):\s*/i);
    if (!match) return;

    const prefix = match[0];
    const label = match[1] + ' ' + match[2].replace(/^Eyelids$/i, 'Lids');
    $('<span class="rx-finding-label">').text(label.toUpperCase()).insertBefore(row.$input);
    row.$input.data('prefix', prefix).val(row.$name.val().slice(prefix.length))
        .attr({ 'aria-label': label, maxlength: 255 - prefix.length });
}

// Replace a saved hidden value with the corresponding named control from the form.
function addDetail(row, template, field, initialValue) {
    const name = row.$element.attr('data-prefix') + '[' + field + ']';
    const $saved = row.$element.children('input').filter((_, input) => input.name === name);
    const $control = $(document.getElementById(template).content.firstElementChild.cloneNode(true));
    $control.attr('name', name).val($saved.val() ?? initialValue);
    $saved.remove();
    row.$element.find('.app-prescription-clinical-item-name').after($control);
}

function prepareAdvice(row, option) {
    row.$input.attr({ 'aria-label': 'Advice (EN)', placeholder: 'English' });
    addDetail(row, 'rx-advice-bangla', 'name_bn', option?.name_bn || '');
}

function prepareInvestigation(row, option) {
    // Legacy records without a recorded eye must stay unspecified.
    addDetail(row, 'rx-investigation-eye', 'eye', option ? 'BE/OU' : '');
}

// Build one named item using an index above all previously rendered rows.
function createRow(state, name, option) {
    const index = state.nextIndex++;
    const markup = state.$template.html().replaceAll('__INDEX__', String(index));
    const row = rowControls($(markup));
    row.$name.val(name);
    row.$input.val(name);
    state.prepareRow?.(row, option);
    if (option) row.$element.addClass('is-editing');
    return row;
}

// Reuse rows for retained names so duration and notes survive selection changes.
function syncRows(state, option) {
    const remaining = state.rows;
    const ordered = new Map();

    for (const name of selectedNames(state.$value)) {
        if (ordered.has(name)) continue;
        const row = remaining.get(name) || createRow(state, name, option);
        remaining.delete(name);
        ordered.set(name, row);
        if (!row.$element.hasClass('is-editing')) confirmRow(row);
        if (!row.$element.parent().is(state.$container)) row.$element.insertBefore(state.$template);
    }

    for (const row of remaining.values()) row.$element.remove();
    state.rows = ordered;
}

// Restore valid saved rows and advance the counter to prevent duplicate input names.
function restoreSavedRows(state) {
    state.$container.children('.app-prescription-clinical-item').each(function () {
        const row = rowControls($(this));
        const name = row.$name.val().trim();
        const inputName = row.$name.attr('name');
        const indexMatch = inputName.slice(state.namePrefix.length).match(/^\[(\d+)\]\[name\]$/);
        const index = indexMatch ? Number(indexMatch[1]) : NaN;

        if (!name || !Number.isSafeInteger(index) || state.rows.has(name)) {
            row.$element.remove();
            return;
        }

        state.nextIndex = Math.max(state.nextIndex, index + 1);
        state.prepareRow?.(row);
        state.rows.set(name, row);
    });
}

function confirmRow(row) {
    const extra = row.$element.find('.rx-item-extra').val();
    row.$element.find('.prescription-clinical-item-title').text([row.$name.val(), extra].filter(Boolean).join(' — '));
    row.$element.removeClass('is-editing');
}

function initializeContainer($container, prepareRow) {
    if (!$container.length) return;
    const $value = $($container.attr('data-value'));
    const state = {
        $container,
        $value,
        prepareRow,
        $template: $container.children('.prescription-clinical-item-template'),
        namePrefix: $container.attr('data-name'),
        rows: new Map(),
        nextIndex: 0,
    };

    restoreSavedRows(state);
    $value.on('change.prescriptionClinicalItems', (_, option) => syncRows(state, option));
    $container.on('click', '.rx-edit', function () {
        $(this).closest('.app-prescription-clinical-item').addClass('is-editing').find('.rx-item-name').trigger('focus');
    });
    $container.on('keydown', '.rx-item-name, input.rx-item-extra', function (event) {
        if (event.key !== 'Enter' || event.originalEvent?.isComposing) return;
        event.preventDefault();
        $(this).trigger('change').closest('.app-prescription-clinical-item').find('.rx-confirm').trigger('click');
    });
    $container.on('change', '.rx-item-name', function () {
        const row = rowControls($(this).closest('.app-prescription-clinical-item'));
        const previous = row.$name.val();
        const prefix = row.$input.data('prefix') || '';
        const value = this.value.trim();
        const name = prefix + value;
        if (name === previous) return;
        const names = selectedNames($value);
        if (!value || names.some(item => item.toLowerCase() === name.toLowerCase() && item !== previous)) {
            this.value = previous.slice(prefix.length);
            window.showToast('Enter a unique item name.', 'warning');
            return;
        }
        row.$name.val(name);
        state.rows.delete(previous);
        state.rows.set(name, row);
        $value.val(names.map(item => item === previous ? name : item).join('\n')).trigger('change');
    });
    $container.on('click', '.rx-confirm', function () {
        confirmRow(rowControls($(this).closest('.app-prescription-clinical-item')));
    });
    $container.on('click', '.rx-delete', function () {
        const $row = $(this).closest('.app-prescription-clinical-item');
        const name = String($row.find('input[name$="[name]"]').val() || '').trim();
        $value.val(selectedNames($value).filter(selected => selected !== name).join('\n')).trigger('change');
    });
    syncRows(state);
}

// Initialize each clinical item editor.
export function initializePrescriptionClinicalItems() {
    initializeContainer($('#prescription-chief_complaints-section .app-prescription-clinical-items'));
    initializeContainer($('#prescription-diagnosis-section .app-prescription-clinical-items'));
    initializeContainer($('#prescription-examination-section .app-prescription-clinical-items'), prepareFinding);
    initializeContainer($('#prescription-advice-section .app-prescription-clinical-items'), prepareAdvice);
    initializeContainer($('#prescription-investigations-section .app-prescription-clinical-items'), prepareInvestigation);
}
