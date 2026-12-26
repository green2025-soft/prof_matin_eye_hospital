@php
    $noteValue = getValue($noteField, $record);
@endphp

<section class="app-prescription-section" id="prescription-{{ $noteField }}-section">
    <h3>{{ $noteLabel }}</h3>
    <div class="app-prescription-search">
        @include('prescription::prescriptions.preset-search', ['pickerField' => $noteField])
    </div>
    @include('prescription::prescriptions.preset-picker', [
        'pickerField' => $noteField,
        'pickerValue' => $noteValue,
    ])
    @include('prescription::prescriptions.clinical-items', ['pickerField' => $noteField])
</section>
