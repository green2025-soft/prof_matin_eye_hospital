<div class="app-prescription-picker-search position-relative mx-auto">
    <label class="visually-hidden" for="{{ $pickerField }}-search">Search or add an item</label>
    <select class="prescription-picker-search" id="{{ $pickerField }}-search" multiple
        data-placeholder="{{ $hint ?? 'Click or search...' }}"></select>
    <i class="fa-solid fa-magnifying-glass app-prescription-search-icon" aria-hidden="true"></i>
</div>
