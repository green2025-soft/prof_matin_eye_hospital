@extends('core::layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="app-prescription-workspace d-flex flex-column">
        <div class="app-page-heading flex-shrink-0 mb-0">
            <h1 class="h4 mb-0">{{ $pageTitle }}</h1>
            <div class="d-flex flex-wrap gap-2">

                <a class="btn btn-outline-success " href="{{ route($routePrefix.'.index') }}">
                    <i class="fa-solid fa-clock-rotate-left me-2" aria-hidden="true"></i>Prescription List
                </a>
            </div>
        </div>

        <form class="d-flex flex-column" id="prescription-form" action="{{ $formAction }}" method="POST">
            @csrf
            @if ($formMethod !== 'POST')
                @method($formMethod)
            @endif

            <div class="app-card app-prescription-editor d-flex flex-column overflow-hidden">

                <div class="app-prescription-editor-identity flex-shrink-0">
                    @include('prescription::partials.identity')
                </div>

                <div class="app-prescription-editor-body row g-0 flex-nowrap flex-grow-1">
                    <aside class="app-prescription-editor-notes col-12 col-lg overflow-auto" id="prescription-notes-pane">
                        @if ($settings['general_measurements_enabled'])
                            @include('prescription::prescriptions.measurements')
                        @endif
                        @if ($settings['general_chief_complaints_enabled'])
                            @include('prescription::prescriptions.note-field', [
                                'noteField' => 'chief_complaints',
                                'noteLabel' => 'C/C (Chief Complaints)',
                                'hint' => 'Click or search complaint...',
                            ])
                        @endif
                        @if ($settings['general_examination_enabled'])
                            @include('prescription::prescriptions.note-field', [
                                'noteField' => 'examination',
                                'noteLabel' => 'O/E (Ocular Findings)',
                                'hint' => 'Click or search OD/OS finding...',
                            ])
                        @endif
                        @if ($settings['general_diagnosis_enabled'])
                            @include('prescription::prescriptions.note-field', [
                                'noteField' => 'diagnosis',
                                'noteLabel' => 'Dx (Diagnosis)',
                                'hint' => 'Click or search diagnosis...',
                            ])
                        @endif
                        @if ($settings['general_investigations_enabled'])
                            @include('prescription::prescriptions.investigations-field')
                        @endif
                        @if ($settings['general_advice_enabled'])
                            @include('prescription::prescriptions.note-field', [
                                'noteField' => 'advice',
                                'noteLabel' => 'Advice / পরামর্শ',
                                'hint' => 'Search advice (EN / বাংলা)...',
                            ])
                            <template id="rx-advice-bangla">
                                <input class="form-control form-control-sm rx-item-extra" type="text"
                                    lang="bn" maxlength="255" placeholder="বাংলা" aria-label="Advice (BN)">
                            </template>
                        @endif

                        @if ($settings['general_surgery_advice_enabled'])
                            <section class="app-prescription-section">
                                <h3><label for="surgery_advice">Surgery / OT Advice (Optional)</label></h3>
                                <div class="rx-entry rx-inline-field">
                                    <textarea class="{{ inputClass('surgery_advice') }}" id="surgery_advice"
                                        name="surgery_advice" rows="1" maxlength="5000"
                                        placeholder="e.g. Phaco + IOL (RE)">{{ getValue('surgery_advice', $record) }}</textarea>
                                    <strong class="rx-summary-label">Surgery / OT Advice:</strong>
                                    @include('prescription::prescriptions.entry-buttons')
                                </div>
                                @error('surgery_advice')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </section>
                        @endif
                        @if ($settings['general_follow_up_enabled'])
                            @include('prescription::prescriptions.follow-up-field')
                        @endif
                    </aside>

                    <section class="app-prescription-editor-treatment col-12 col-lg d-flex flex-column position-relative overflow-auto"
                        id="prescription-treatment-pane">
                        <img class="app-prescription-watermark" src="{{ asset('prescription-bg.png') }}"
                            width="500" height="500" alt="">
                        @if ($settings['general_treatment_plan_enabled'])
                            <div class="row g-2 align-items-start mb-3">
                                <div class="col-4 col-md-4">
                                    <label class="form-label" for="treatment_title"><b>Title</b></label>
                                    <input class="{{ inputClass('treatment_title') }}" id="treatment_title" type="text"
                                        name="treatment_title" maxlength="255"
                                        value="{{ getValue('treatment_title', $record, 'Treatment Plan') }}"
                                        {{ inputAttrs('treatment_title', 'treatment_title') }}>
                                    @error('treatment_title')
                                        <div class="invalid-feedback d-block" id="treatment_title-error">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-8 col-md-8">
                                    <label class="form-label" for="treatment_value"><b>Value</b></label>
                                    <textarea class="{{ inputClass('treatment_value') }}" id="treatment_value"
                                        name="treatment_value" rows="1"
                                        {{ inputAttrs('treatment_value', 'treatment_value') }}>{{ getValue('treatment_value', $record) }}</textarea>
                                    @error('treatment_value')
                                        <div class="invalid-feedback d-block" id="treatment_value-error">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        @endif
                        @if ($settings['general_medicines_enabled'])
                            @include('prescription::prescriptions.medicines', [
                                'medicineRows' => $hasOldMedicines ? $medicineInputs : $record->medicines,
                            ])
                        @endif
                        <span class="app-prescription-pad-signature align-self-end pt-3 mt-auto">Signature</span>
                    </section>
                </div>
            </div>

            <div class="app-prescription-editor-actions d-flex flex-shrink-0 flex-wrap justify-content-end gap-2">
                <a class="btn btn-warning" href="{{ route($routePrefix.'.index') }}">Cancel</a>
                <button class="btn btn-primary px-4" type="submit">
                    <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>{{ $submitLabel }}
                </button>
            </div>
        </form>
    </div>

    @if ($canCreatePatient)
        @include('hospital::patients.modal')
    @endif

    @if ($settings['general_medicines_enabled'])
        <template id="prescription-medicine-template">
            @include('prescription::prescriptions.medicine-row', ['medicineIndex' => '__INDEX__', 'medicine' => []])
        </template>
    @endif
@endsection
