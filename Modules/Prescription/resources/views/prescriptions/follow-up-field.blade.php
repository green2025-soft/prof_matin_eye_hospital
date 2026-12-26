@php
    $followUpDate = getValue('follow_up_date', null, $record->follow_up_date?->format('Y-m-d'));
@endphp

<section class="app-prescription-section" id="prescription-follow-up-section">
    <h3><label for="follow_up_date">Next Follow-up Date</label></h3>
    <div class="rx-entry rx-inline-field">
        <div class="input-group input-group-sm" data-datepicker>
            <input class="{{ inputClass('follow_up_date') }}" id="follow_up_date" name="follow_up_date"
                type="text" inputmode="numeric" autocomplete="off" placeholder="YYYY-MM-DD"
                value="{{ $followUpDate }}" data-input {{ inputAttrs('follow_up_date') }}>
            <button class="btn btn-outline-secondary" type="button" data-toggle
                aria-controls="follow_up_date" aria-label="Choose follow-up date" title="Choose follow-up date">
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
            </button>
        </div>
        @include('prescription::prescriptions.entry-buttons')
    </div>
    @error('follow_up_date')
        <div class="invalid-feedback d-block" id="follow_up_date-error">{{ $message }}</div>
    @enderror
</section>
