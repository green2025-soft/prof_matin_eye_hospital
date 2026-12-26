@php
    $readings = $prescription->examination_details;
    $vision = [];
    $pressures = [];
    foreach (['od' => 'R/E', 'os' => 'L/E'] as $side => $eye) {
        $va = data_get($readings, 'visual_acuity.'.$side.'_without_glasses');
        $withGlasses = data_get($readings, 'visual_acuity.'.$side.'_with_glasses');
        $bcva = data_get($readings, 'bcva_'.$side);
        $iop = data_get($readings, 'iop.'.$side);

        $values = array_filter([
            filled($va) ? 'VA: '.$va : null,
            filled($withGlasses) ? 'With glasses: '.$withGlasses : null,
            filled($bcva) ? '(BCVA '.$bcva.')' : null,
        ]);
        if ($values) {
            $vision[] = $eye.' '.implode(' ', $values);
        }
        if (filled($iop)) {
            $pressures[] = $eye.' '.$iop.(is_numeric($iop) ? ' mmHg' : '');
        }
    }
    $systolic = $readings?->bp_systolic ?? null;
    $diastolic = $readings?->bp_diastolic ?? null;
    $sugar = $readings?->rbs ?? null;
@endphp

@if ($vision || $pressures || filled($systolic) || filled($diastolic) || filled($sugar))
    <section>
        <h3>Vision &amp; IOP</h3>
        @foreach ($vision as $line)
            <p>{{ $line }}</p>
        @endforeach
        @if ($pressures)
            <p>IOP: {{ implode(' | ', $pressures) }}</p>
        @endif
        @if (filled($systolic) || filled($diastolic))
            <p>BP: {{ $systolic ?? '—' }}/{{ $diastolic ?? '—' }}</p>
        @endif
        @if (filled($sugar))
            <p>RBS: {{ $sugar }}</p>
        @endif
    </section>
@endif
