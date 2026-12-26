@extends('prescription::prints.consultation')

@section('prescription-content')
    <div class="app-prescription-body">
        <aside class="app-prescription-clinical">
            @if ($chiefComplaints !== null && ($chiefComplaints->isNotEmpty() || filled($prescription->chief_complaints)))
                <section>
                    <h3>C/C (Chief Complaints)</h3>
                    @forelse ($chiefComplaints as $complaint)
                        {{ trim(getPricriptionLine($complaint)) }}@unless ($loop->last),@endunless
                    @empty
                        {{ $prescription->chief_complaints }}
                    @endforelse
                </section>
            @endif

            @if ($showMeasurements)
                @include('prescription::prints.vision')
            @endif
            @if ($historyNotes !== null)
                @include('prescription::prints.history')
            @endif
            @if ($examinationNotes !== null)
                @include('prescription::prints.examination')
            @endif
            @if ($diagnosisNotes !== null)
                @include('prescription::prints.selected-notes', [
                    'heading' => 'Dx (Diagnosis)',
                    'className' => '',
                    'text' => $prescription->diagnosis,
                    'details' => $diagnosisNotes,
                ])
            @endif
            @if ($investigationNotes !== null && ($investigationNotes->isNotEmpty() || filled($prescription->investigations)))
                <section>
                    <h3>Investigations / Tests</h3>
                    @forelse ($investigationNotes as $investigation)
                        <p>
                            {{ trim(getPricriptionLine($investigation)) }}
                            @if (filled($investigation->eye ?? null))
                                — {{ $investigation->eye }}
                            @endif
                        </p>
                    @empty
                        <p class="app-prescription-text">{{ $prescription->investigations }}</p>
                    @endforelse
                </section>
            @endif
        </aside>

        <div class="app-prescription-treatment">
            @if ($showTreatmentPlan && (filled($prescription->treatment_value)
                || (filled($prescription->treatment_title) && $prescription->treatment_title !== 'Treatment Plan')))
                <section>
                    <h3>{{ $prescription->treatment_title }}</h3>
                    <p class="app-prescription-text">{{ $prescription->treatment_value }}</p>
                </section>
            @endif

            @if ($medicines !== null)
                <h2 class="app-prescription-rx">Rx</h2>
                <ol class="app-prescription-medicine-list">
                    @forelse ($medicines as $medicine)
                        @php
                            $type = $dosageTypes[$medicine->dosage_type] ?? null;
                            $dose = trim($medicine->frequency.(filled($medicine->dose) ? ' '.$medicine->dose.' করে' : ''));
                            $duration = trim((string) $medicine->duration);
                            if (preg_match('/^\d+\s+(?:days?|weeks?|months?|years?)$/i', $duration)) {
                                $duration = 'For '.$duration;
                            }
                            $schedule = implode(' • ', array_filter([$dose, $duration], 'filled'));
                            $bangla = implode(' — ', array_filter([$medicine->directions_bn, $medicine->instructions], 'filled'));
                        @endphp
                        <li class="rx-medicine-lines">
                            <strong>
                                @if ($type)
                                    [{{ $type }}]
                                @endif
                                {{ $medicine->medicine_name }}
                                @if (filled($medicine->generic?->name))
                                    ({{ $medicine->generic->name }})
                                @endif
                                @if (filled($medicine->administration_route))
                                    <span class="rx-medicine-route">— {{ $medicine->administration_route }}</span>
                                @endif
                            </strong>
                            <div class="rx-medicine-schedule"
                                @if (blank($dose) && filled($medicine->directions_bn)) data-bangla-dose="{{ $medicine->directions_bn }}" @endif>{{ $schedule }}</div>
                            <div lang="bn" @if (blank($medicine->directions_bn) && filled($dose)) data-english-dose="{{ $dose }}" @endif>{{ $bangla }}</div>
                        </li>
                    @empty
                        <li class="list-unstyled text-body-secondary">No medicines prescribed.</li>
                    @endforelse
                </ol>
            @endif

            @if ($showSurgeryAdvice && filled($prescription->surgery_advice))
                <section class="rx-surgery">
                    <strong>Surgery / OT Advice:</strong>
                    <span class="app-prescription-text">{{ $prescription->surgery_advice }}</span>
                </section>
            @endif
            @if ($adviceNotes !== null && ($adviceNotes->isNotEmpty() || filled($prescription->advice)))
                <section class="rx-advice">
                    <h3>Advice / পরামর্শ</h3>
                    @forelse ($adviceNotes as $adviceNote)
                        <p class="app-prescription-text">{{ trim(getPricriptionLine($adviceNote)) }}</p>
                        @if (filled($adviceNote->name_bn ?? null))
                            <p class="app-prescription-text" lang="bn">{{ $adviceNote->name_bn }}</p>
                        @endif
                    @empty
                        <p class="app-prescription-text">{{ $prescription->advice }}</p>
                    @endforelse
                </section>
            @endif
            @if ($showFollowUp)
                @include('prescription::prints.follow-up')
            @endif
        </div>
    </div>
@endsection
