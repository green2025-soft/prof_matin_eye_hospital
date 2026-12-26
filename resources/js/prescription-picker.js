import $ from './jquery';
import { createEmptySearchGuard } from './select2-empty-search';

// Compare names without leading spaces or letter-case differences.
function itemKey(name) {
    return name.trim().toLocaleLowerCase();
}

// Read the selected names stored in the submitted textarea.
function selectedNames(state) {
    return String(state.$value.val() || '').split(/\r?\n/).filter(name => name.trim());
}

// Show or clear feedback for this picker only.
function showError(state, message = '') {
    state.$error.text(message).prop('hidden', !message);
}

// A preset can be created only after an empty search and when its name is unknown.
function canCreatePreset(state) {
    return state.emptySearch.canCreate(state.term) && !state.knownNames.has(itemKey(state.term));
}

// Keep the Create button consistent with the current search result.
function updateCreateButton(state) {
    state.$create.prop('hidden', !canCreatePreset(state));
}

// Remember the typed name and reset creation eligibility for a changed search.
function setSearchTerm(state, term) {
    state.term = String(term || '').trim();
    state.emptySearch.setTerm(state.term);
    updateCreateButton(state);
}

// Mirror the submitted names in Select2.
function syncSelection(state) {
    const names = selectedNames(state);
    const nativeNames = new Set(state.$search.find('option').map(function () {
        return $(this).val();
    }).get());

    for (const name of names) {
        if (!nativeNames.has(name)) {
            state.$search.append($('<option>', { value: name, text: name }));
            nativeNames.add(name);
        }
    }
    state.$search.val(names).trigger('change.select2');
}

// Write the submitted names and clear previous picker feedback.
function writeSelection(state, names, option) {
    showError(state);
    state.$value.val(names.join('\n')).trigger('change', [option]);
}

// Add one new name after existing selections to preserve entry order.
function selectName(state, option) {
    const name = option.name || option.text;
    const names = selectedNames(state);
    const key = itemKey(name);
    if (names.some(selected => itemKey(selected) === key)) {
        syncSelection(state);
        return;
    }

    writeSelection(state, [...names, name], option);
}

// Remove a selected name while preserving the order of the remaining items.
function removeName(state, name) {
    const key = itemKey(name);
    const remaining = selectedNames(state).filter(selected => itemKey(selected) !== key);
    writeSelection(state, remaining);
}

// Reuse a cached catalog page or request it from the existing selector route.
function fetchOptions(state, search, page) {
    const key = JSON.stringify([search, page]);
    const cached = state.cache.get(key);
    if (cached) {
        // Select2 can cancel a previous request even when its result came from cache.
        return $.Deferred().resolve(cached).promise({ abort() {} });
    }

    return $.ajax({
        url: state.$picker.attr('data-url'),
        data: { search, page },
        dataType: 'json',
        headers: { Accept: 'application/json' },
        timeout: 15000,
    }).done(data => {
        state.cache.set(key, data);
        for (const option of data.results) state.knownNames.add(itemKey(option.name));
        updateCreateButton(state);
    });
}

function optionResult(option) {
    return $('<strong>').text([option.name, option.name_bn].filter(Boolean).join(' — '));
}

function complaintResult(option) {
    return $('<strong>').text([option.name_bn, option.name].filter(Boolean).join(' — '));
}

function twoColumns(name, description) {
    return $('<span class="rx-option-columns">').append(
        $('<strong>').text(name),
        $('<small>').text(description),
    );
}

function adviceResult(option) {
    return twoColumns(option.name, option.name_bn);
}

function investigationResult(option) {
    const rate = value => String(value).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1');
    const prices = '1 Eye: ' + rate(option.single_rate) + ' / Both: ' + rate(option.both_rate) + ' BDT';
    return twoColumns(option.name, [option.category?.name, prices].filter(Boolean).join(' • '));
}

// Follow typing in both Select2 search fields without adding duplicate handlers.
function bindSearchField(state) {
    const select = state.$search.data('select2');
    const $fields = select.$container.add(select.$dropdown).find('.select2-search__field');
    $fields.off('input.prescriptionPicker').on('input.prescriptionPicker', function () {
        setSearchTerm(state, $(this).val());
    });
}

// Deliver only the active search request, including cached selector responses.
function transportSearch(state, params, success, failure) {
    const request = fetchOptions(state, params.data.search, params.data.page);
    state.searchRequest = request;
    request.done(data => {
        if (state.searchRequest === request) success(data);
    }).fail((xhr, status) => {
        if (status !== 'abort' && state.searchRequest === request) {
            failure(xhr);
            window.showToast('Items could not be loaded. Please try again.', 'error');
        }
    }).always(() => {
        if (state.searchRequest === request) state.searchRequest = null;
    });
    return request;
}

// Connect Select2 search, paging and selection to this picker's saved value.
function initializeSearch(state) {
    state.emptySearch = createEmptySearchGuard(state.$search);
    state.$search.on('prescription:searchEligibility', () => updateCreateButton(state));
    state.$search.select2({
        width: '100%',
        placeholder: state.$search.attr('data-placeholder'),
        tags: true,
        closeOnSelect: true,
        maximumInputLength: 255,
        dropdownCssClass: 'rx-clinical-results',
        templateResult: option => option.loading || option.newTag ? option.text : state.renderOption(option),
        // Allow a typed name only after this exact search returned no matches.
        createTag(params) {
            const name = String(params.term || '').trim();
            return state.emptySearch.canCreate(name) ? { id: name, name, text: name, newTag: true } : null;
        },
        ajax: {
            delay: 250,
            // Associate the request with the term used to determine creation eligibility.
            data(params) {
                setSearchTerm(state, params.term);
                state.emptySearch.begin(params);
                return { search: state.term.slice(0, 80), page: params.page || 1 };
            },
            transport(params, success, failure) {
                return transportSearch(state, params, success, failure);
            },
            // Normalize catalog names for Select2 and reject stale search results.
            processResults(data, params) {
                if (!state.emptySearch.complete(params, data.results.length, data.pagination?.more)) {
                    return { results: [], pagination: { more: false } };
                }
                // Select2 4.1's AJAX normalization needs the adapter context preserved.
                return {
                    results: data.results.map(option => this._normalizeItem({
                        ...option,
                        id: option.name,
                        text: option.name,
                    })),
                    pagination: data.pagination,
                };
            },
        },
    });
    state.$search.on('select2:open.prescriptionPicker', () => bindSearchField(state))
        .on('select2:select.prescriptionPicker', event => {
            selectName(state, event.params.data);
            setSearchTerm(state, '');
        })
        .on('select2:unselect.prescriptionPicker', event => {
            removeName(state, event.params.data.name || event.params.data.text);
        });
    bindSearchField(state);
    state.emptySearch.bindSearch();
}

// Select a newly saved preset and refresh this picker's cached choices.
function presetSaved(state, option) {
    state.cache.clear();
    state.knownNames.add(itemKey(option.name));
    selectName(state, option);
    state.$search.select2('close');
    state.$search.data('select2').$container.find('.select2-search__field').val('');
    setSearchTerm(state, '');
    window.showToast('Item saved to list.', 'success');
}

// Keep validation beside this picker and use Toastr for a request failure.
function presetFailed(state, xhr, status) {
    if (status === 'abort') return;

    if (xhr.status === 422) {
        const messages = Object.values(xhr.responseJSON?.errors || {}).flat().join(' ');
        showError(state, messages || 'Check the item name and try again.');
        return;
    }
    window.showToast('The item could not be saved. Please try again.', 'error');
}

// Save once; success, field errors and button cleanup each have one clear owner.
function savePreset($button) {
    const state = $($button.attr('data-picker')).data('prescriptionPicker');
    const name = state.term;
    if (!canCreatePreset(state) || $button.data('prescriptionPresetRequest')) return;

    showError(state);
    const $spinner = $('<span>', {
        class: 'spinner-border spinner-border-sm me-2',
        'aria-hidden': 'true',
    }).prependTo($button);
    $button.prop('disabled', true).attr('aria-busy', 'true');

    const request = $.ajax({
        url: $button.attr('data-url'),
        method: 'POST',
        data: {
            section: $button.attr('data-section'),
            name,
            ordering: 0,
            _token: $('#prescription-form input[name="_token"]').val(),
        },
        dataType: 'json',
        headers: { Accept: 'application/json' },
        timeout: 30000,
    });
    $button.data('prescriptionPresetRequest', request);
    request.done(option => presetSaved(state, option))
        .fail((xhr, status) => presetFailed(state, xhr, status))
        .always(() => {
            $button.removeData('prescriptionPresetRequest').prop('disabled', false).removeAttr('aria-busy');
            $spinner.remove();
        });
}

// Keep the search selection in sync with the submitted names.
function initializePicker($picker, renderOption) {
    if (!$picker.length || $picker.data('prescriptionPicker')) return;

    const target = '#' + $picker.attr('id');
    const state = {
        $picker,
        renderOption,
        $value: $picker.find('.prescription-picker-value'),
        $search: $($picker.attr('data-search')),
        $create: $('.prescription-preset-save[data-picker="' + target + '"]'),
        $error: $picker.find('.prescription-picker-error'),
        knownNames: new Set(),
        cache: new Map(),
        searchRequest: null,
        term: '',
    };
    $picker.data('prescriptionPicker', state);
    initializeSearch(state);
    state.$value.on('change.prescriptionPicker', () => syncSelection(state));
    updateCreateButton(state);
    syncSelection(state);
}

export function initializePrescriptionPickers() {
    initializePicker($('#chief_complaints-picker'), complaintResult);
    $('#examination-picker, #diagnosis-picker').each(function () {
        initializePicker($(this), optionResult);
    });
    initializePicker($('#advice-picker'), adviceResult);
    initializePicker($('#investigations-picker'), investigationResult);
    $('.prescription-preset-save').on('click', function () {
        savePreset($(this));
    });
}
