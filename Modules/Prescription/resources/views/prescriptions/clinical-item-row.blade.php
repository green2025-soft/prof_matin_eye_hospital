@php
    $clinicalField = 'section_details.'.$pickerField.'.'.$clinicalIndex;
    $clinicalName = 'section_details['.$pickerField.']['.$clinicalIndex.']';
    $clinicalErrorId = str_replace('.', '-', $clinicalField);
    $clinicalNameValue = data_get($clinicalItem, 'name');
@endphp

<div class="app-prescription-clinical-item" data-prefix="{{ $clinicalName }}">
    <div class="app-prescription-clinical-item-name">
        <span class="prescription-clinical-item-title">{{ $clinicalNameValue }}</span>
        <input class="form-control form-control-sm rx-item-name" maxlength="255" aria-label="Item name"
            value="{{ $clinicalNameValue }}">
        <input type="hidden" name="{{ $clinicalName }}[name]" form="prescription-form"
            value="{{ $clinicalNameValue }}">
        @error($clinicalField.'.name')
            <span class="invalid-feedback d-block" id="{{ $clinicalErrorId }}-name-error">{{ $message }}</span>
        @enderror
    </div>
    {{-- Preserve existing details when an older prescription is edited. --}}
    @foreach (['duration', 'duration_unit', 'notes', 'name_bn', 'eye'] as $detail)
        @if (filled($clinicalItem[$detail] ?? null))
            <input type="hidden" name="{{ $clinicalName }}[{{ $detail }}]" value="{{ $clinicalItem[$detail] }}">
        @endif
        @error($clinicalField.'.'.$detail)
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    @endforeach
    @include('prescription::prescriptions.entry-buttons')
</div>
