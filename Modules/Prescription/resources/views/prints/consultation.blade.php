@extends('core::layouts.app')

@section('title', $documentTitle.' '.$referenceNumber)

@section('content')
    <div class="rx-pad">
        <div class="rx-pad-actions d-print-none">
            @if ($queueUrl)
                <a class="btn" href="{{ $queueUrl }}">← Chamber Queue</a>
            @else
                <a class="btn" href="{{ $backUrl }}">← Prescription List</a>
            @endif
            @if ($canEdit)
                <a class="btn" href="{{ $editUrl }}">Edit</a>
            @endif
            @if ($glassUrl)
                <a class="btn rx-pad-switch" href="{{ $glassUrl }}">Switch to Pad 2 (Glass Rx)</a>
            @endif
            <button class="btn rx-pad-print ms-auto" type="button" data-print
                data-print-config="{{ htmlJson($printConfiguration) }}">
                Print Pad 1 ({{ strtoupper($paperSize) }})
            </button>
        </div>

        <form class="rx-paper-options d-print-none"
            data-padding-key="rx.padding.{{ $prescription->branch_id }}.{{ $prescription->doctor_id }}.{{ $paperSize }}">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <label class="d-flex align-items-center gap-2 mb-0">
                    <input type="checkbox" class="form-check-input mt-0" id="rx-preprinted" aria-controls="rx-paper-padding">
                    Pre-Printed Paper Mode
                </label>
                <button type="submit" class="btn">Save Padding</button>
            </div>
            <div id="rx-paper-padding" hidden>
                <label for="rx-top-padding" class="mb-0">Header space (mm)</label>
                <input type="number" class="form-control form-control-sm" id="rx-top-padding"
                    min="0" max="100" step="0.5" value="35" required>
            </div>
        </form>

        <article @class([
            'app-card app-invoice-document app-prescription-document rx-sheet',
            'app-prescription-paper-a5' => $paperSize === 'a5',
            'app-prescription-paper-custom' => $paperSize === 'custom',
        ])>
            @if ($showHeader)
                <header class="rx-letterhead">
                    <div lang="bn">
                        <h2>{{ $doctor?->bn_name }}</h2>
                        <p>{{ $doctor?->bn_education_degree }}</p>
                        <p>{{ $doctor?->bn_specialist }}</p>
                        <p>{{ $doctor?->bn_current_employment }}</p>
                        @if (filled($doctor?->bn_bmdc_reg))
                            <b>বিএমডিসি রেজি. {{ $doctor->bn_bmdc_reg }}</b>
                        @endif
                    </div>
                    <div class="rx-hospital">
                        <p>{{ $company['tagline'] }}</p>
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="">
                        @else
                            <svg viewBox="0 0 96 30" aria-hidden="true">
                                <path d="M2 15Q48 -9 94 15Q48 39 2 15Z" fill="white" stroke="#0b1b32" stroke-width="1.6"/>
                                <circle cx="48" cy="15" r="11.5" fill="#14243b"/>
                                <circle cx="48" cy="15" r="5.6" fill="#00776f"/>
                                <circle cx="52" cy="11" r="2.3" fill="white"/>
                            </svg>
                        @endif
                        <strong>{{ $company['name'] }}</strong>
                    </div>
                    <div class="text-end">
                        <h2>{{ $doctor?->name }}</h2>
                        <p>{{ $doctor?->education_degree }}</p>
                        <p>{{ $doctor?->designation }}</p>
                        <p>{{ $doctor?->current_employment }}</p>
                        <p>{{ $doctor?->specialist }}</p>
                        @if (filled($doctor?->bmdc_reg))
                            <b>BMDC Reg. {{ $doctor->bmdc_reg }}</b>
                        @endif
                    </div>
                </header>
            @endif

            <div class="rx-record-heading">
                <span>{{ $patient?->patient_id }}</span>
                <strong>Doctor’s Consultation Record</strong>
                <span>{{ $referenceNumber }}</span>
            </div>
            <div class="rx-patient-line">
                <span><b>Name:</b> {{ $patient?->name }}</span>
                <span><b>Age:</b> {{ strtr($patientAge, ['y' => ' Y', 'm' => ' M', 'd' => ' D']) }}
                    @if ($patient?->gender)({{ ucfirst($patient->gender) }})@endif</span>
                <span><b>Visit Date:</b> {{ $entryDate }}</span>
                <span><b>Serial:</b> {{ filled($serial) ? '#'.$serial : '—' }}</span>
            </div>

            @yield('prescription-content')

            @if ($chambers || filled($chamberContact))
                <footer class="rx-chamber-footer">
                    @foreach ($chambers as $key => $chamber)
                        <section class="rx-{{ $key }}">
                            <h3 class="rx-chamber-label">{{ $chamber['label'] }}</h3>
                            @if (filled($chamber['name']))
                                <h4>{{ $chamber['name'] }}</h4>
                            @endif
                            @if (filled($chamber['hours']))
                                <b class="text-decoration-underline">Consultation Hours</b>
                                <p class="app-prescription-text">{{ $chamber['hours'] }}</p>
                            @endif
                            @if (filled($chamber['location']))
                                <p><b>Location:</b> {{ $chamber['location'] }}</p>
                            @endif
                            @if (filled($chamber['phone']))
                                <p><b>Phone:</b> {{ $chamber['phone'] }}</p>
                            @endif
                        </section>
                    @endforeach
                    @if (filled($chamberContact))
                        <p class="rx-chamber-contact">{{ $chamberContact }}</p>
                    @endif
                </footer>
            @endif
        </article>

        <div class="rx-pad-actions d-print-none mt-2">
            <a class="btn" href="{{ $backUrl }}">Prescription List</a>
            @if ($canCreate)
                <a class="btn" href="{{ $copyUrl }}">Use as new</a>
            @endif
        </div>
    </div>
@endsection
