<section class="app-prescription-section" id="prescription-rx-section">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="app-prescription-rx mb-0">Rx</h2>
        <button type="button" id="custom-medicine" class="btn btn-sm btn-outline-secondary">+ Custom Medicine</button>
    </div>
    <div class="app-prescription-search">
        <div class="app-prescription-rx-search position-relative mx-auto">
            <label class="visually-hidden" for="prescription-medicine-search">Search / Add medicine</label>
            <select id="prescription-medicine-search" multiple
                data-url="{{ route('pharmacy.products.options', ['type' => 'medicine']) }}"></select>
        </div>
    </div>
    @error('medicines')
        <div class="invalid-feedback d-block mb-3">{{ $message }}</div>
    @enderror
    <ol class="app-prescription-editor-medicines list-unstyled mb-0" id="prescription-medicines">
        @foreach ($medicineRows as $medicineIndex => $medicine)
            @include('prescription::prescriptions.medicine-row', [
                'medicineIndex' => $medicineIndex,
                'medicine' => $medicine,
            ])
        @endforeach
    </ol>
    <div class="app-prescription-unit-palette bg-white border rounded shadow-sm" id="prescription-unit-palette"
        role="menu" aria-label="Choose a unit" hidden
        data-url="{{ route('prescription.options.selector', ['section' => 'medicine_unit']) }}">
        <button class="dropdown-item prescription-unit-choice" type="button" role="menuitem" value="">—</button>
        @foreach (['টা', 'চামচ', 'চা চামচ', 'বার', 'টি', 'স্প্রে', 'লাগাবেন', 'ফোটা', 'স্টিক', '±২'] as $unitChoice)
            <button class="dropdown-item prescription-unit-choice" type="button" role="menuitem"
                value="{{ $unitChoice }}">{{ $unitChoice }}</button>
        @endforeach
    </div>
</section>
