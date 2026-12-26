<section class="app-prescription-section" id="prescription-investigations-section">
    <h3>Investigations / Tests</h3>
    <div class="app-prescription-search">
        @include('prescription::prescriptions.picker-search', ['pickerField' => 'investigations', 'hint' => 'Click or search eye / lab test...'])
    </div>
    @include('prescription::prescriptions.picker', [
        'pickerField' => 'investigations',
        'pickerValue' => getValue('investigations', $record),
        'pickerUrl' => route('hospital.investigations.options'),
    ])
    @include('prescription::prescriptions.clinical-items', ['pickerField' => 'investigations'])
    <template id="rx-investigation-eye">
        <select class="form-select form-select-sm rx-item-extra" aria-label="Eye">
            <option value="" hidden>Eye</option>
            @foreach ($investigationEyes as $eye)
                <option value="{{ $eye }}">{{ $eye }}</option>
            @endforeach
        </select>
    </template>
</section>
