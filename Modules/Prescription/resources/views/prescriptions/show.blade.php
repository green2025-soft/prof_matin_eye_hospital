@extends('prescription::prints.layout')

@section('prescription-actions')
    @if ($canCreate)
        <a class="btn btn-info text-danger btn-sm" href="{{ $copyUrl }}"><i class="fa-solid fa-copy me-2"></i>Use as new</a>
    @endif
@endsection

@section('prescription-content')
    <div class="app-prescription-body">
        <aside class="app-prescription-clinical">
            @if ($chiefComplaints->isNotEmpty())
            <section>
                <h3>C/C :</h3>
                <ul>
                    @foreach ($chiefComplaints as $chiefComplaint)
                        <li>{{ getPricriptionLine($chiefComplaint) }}</li>
                    @endforeach
                </ul>
            </section>
            @endif

            @if ($historyNotes !== null)
                @include('prescription::prints.history')
            @endif
            @if ($examinationNotes !== null)
                @include('prescription::prints.examination')
            @endif
            @if ($investigationNotes->isNotEmpty())
                <section class="investigation-section">
                    <h3>Investigation :</h3>
                    <ul>
                        @foreach ($investigationNotes as $investigation)
                        <li>{{ getPricriptionLine($investigation) }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
            @if ($diagnosisNotes !== null)
                @include('prescription::prints.selected-notes', [
                    'heading' => 'Diagnosis :',
                    'className' => '',
                    'text' => $prescription->diagnosis,
                    'details' => $diagnosisNotes,
                ])
            @endif
        </aside>

        <div class="app-prescription-treatment">
            <dl class="row g-1 mb-2">
                @if($prescription->treatment_title)
                <dt class="col-4 text-break">
                    {{  $prescription->treatment_title }}
                </dt>
                <dd class="col-8 app-prescription-text mb-0">{{ $prescription->treatment_value?':':'' }} {{ $prescription->treatment_value }}</dd>
                @endif
            </dl>
            {{-- <h3 class="app-prescription-rx">℞</h3> --}}
            <h5><i class="fa-solid fa-prescription" aria-hidden="true"></i></h5>
            <ol class="app-prescription-medicine-list">

                @forelse ($medicines as $medicine)
                    <li>
                        <h3>
                            {{ $medicine->medicine_name }}
                            @if (filled($medicine->generic?->name))
                                <span class="fw-normal">({{ $medicine->generic->name }})</span>
                            @endif
                        </h3>
                        <p class="app-prescription-text">{{ $medicine->frequency }} {{ $medicine->dose?$medicine->dose.' করে, ':''}} {{ $medicine->instructions?$medicine->instructions.',':'' }} {{ $medicine->duration }}। </p>
                    </li>
                @empty
                    <li class="list-unstyled text-body-secondary">No medicines prescribed.</li>
                @endforelse
            </ol>

             @if ($adviceNotes->isNotEmpty())
                <section>
                    <h3><u>Advice:</u></h3>
                    <ul>
                        @foreach ($adviceNotes as $adviceNote)
                            <li>{{ getPricriptionLine($adviceNote) }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
            @if ($showFollowUp)
                @include('prescription::prints.follow-up')
            @endif
        </div>
    </div>
@endsection
