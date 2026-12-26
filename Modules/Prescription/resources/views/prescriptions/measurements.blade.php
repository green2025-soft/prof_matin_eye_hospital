@php
    $measurements = [
        'visual_acuity.od_without_glasses' => ['R/E Vision (UCVA)', 'R/E VA', '6/6, 6/18, CF'],
        'visual_acuity.os_without_glasses' => ['L/E Vision (UCVA)', 'L/E VA', '6/6, 6/18, CF'],
        'bcva_od' => ['R/E With Glass (BCVA)', 'R/E BCVA', '6/6'],
        'bcva_os' => ['L/E With Glass (BCVA)', 'L/E BCVA', '6/6'],
        'iop.od' => ['R/E IOP (mmHg)', 'R/E IOP', 'mmHg'],
        'iop.os' => ['L/E IOP (mmHg)', 'L/E IOP', 'mmHg'],
        'bp' => ['Blood Pressure (BP)', 'BP', '120/80'],
        'rbs' => ['Blood Sugar (RBS)', 'RBS', '6.5 mmol/L'],
    ];
    $systolic = getValue('examination_details.bp_systolic', $record);
    $diastolic = getValue('examination_details.bp_diastolic', $record);
    $pressure = filled($diastolic) ? $systolic.'/'.$diastolic : $systolic;
@endphp

<section class="app-prescription-section">
    <h3><label for="measurement-search">V/A, IOP, BP &amp; RBS</label></h3>
    <div class="app-prescription-search">
        <select id="measurement-search" multiple>
            @foreach ($measurements as $key => [$description, $label])
                <option value="{{ $key }}">{{ $description }}</option>
            @endforeach
        </select>
    </div>
    @error('examination_details')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
    @foreach ($measurements as $key => [$description, $label, $placeholder])
        @php
            $field = 'examination_details.'.$key;
            $name = 'examination_details['.str_replace('.', '][', $key).']';
            $value = getValue($field, $record);
            $error = $errors->first($field);
            if ($key === 'bp') {
                $name = 'blood_pressure';
                $value = old('blood_pressure', $pressure);
                $error = $errors->first('examination_details.bp_systolic') ?: $errors->first('examination_details.bp_diastolic');
            }
        @endphp
        <div class="rx-entry rx-measurement" data-key="{{ $key }}" @if (blank($value) && !$error) hidden @endif>
            <label for="measure-{{ $loop->index }}" title="{{ $description }}">{{ $label }}</label>
            <input id="measure-{{ $loop->index }}" name="{{ $name }}" placeholder="{{ $placeholder }}"
                class="form-control @if ($error) is-invalid @endif" value="{{ $value }}"
                maxlength="{{ $key === 'bp' ? 101 : 50 }}" autocomplete="off">
            @include('prescription::prescriptions.entry-buttons')
            @if ($error)
                <div class="invalid-feedback d-block">{{ $error }}</div>
            @endif
        </div>
    @endforeach
</section>
