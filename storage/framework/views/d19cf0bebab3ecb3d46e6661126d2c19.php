<?php
    $examination = $prescription->examination_details;
    $pulse = $examination?->pulse ?? null;
    $pulseRhythm = collect([
        'regular' => 'Regular',
        'irregular' => 'Irregular',
        'drop_beat' => 'Drop-beat',
    ])->get($examination?->pulse_rhythm ?? '', '');
    if (filled($pulse) && filled($pulseRhythm)) {
        $pulse .= ' ('.$pulseRhythm.')';
    }

    $temperature = $examination?->temperature ?? null;
    if ($examination?->temperature_normal ?? false) {
        $temperature = 'Normal';
    } elseif (filled($temperature)) {
        $temperature .= ' °'.strtoupper($examination?->temperature_unit ?? 'c');
    }

    $heightVisible = $examination?->height_visible ?? true;
    $otherNotes = [];
    $eyeNotes = [];
    $detailsByName = $examinationNotes->keyBy('name');
    foreach (explode("\n", (string) $prescription->examination) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        if (! preg_match('/^(OD|OS) (Eyelids|Conjunctiva|Cornea|Lens|Fundus):\s*/i', $line, $match)) {
            $otherNotes[] = $line;
            continue;
        }

        $detail = $detailsByName->get($line);
        $text = $detail ? trim(getPricriptionLine($detail)) : $line;
        $area = strcasecmp($match[2], 'Eyelids') === 0 ? 'Lids' : $match[2];
        $eyeNotes[strtolower($match[1])][] = $area.': '.substr($text, strlen($match[0]));
    }

    $eyes = [];
    foreach (['od' => 'R/E (OD)', 'os' => 'L/E (OS)'] as $side => $label) {
        $findings = array_filter([
            'A/S' => data_get($examination, 'anterior_segment.'.$side),
            'FL Stain' => data_get($examination, 'fluorescein_stain.'.$side),
            "Schirmer's Test (mm)" => data_get($examination, 'schirmer_test.'.$side),
            'Fundus Oculi' => data_get($examination, 'fundus_oculi.'.$side),
        ], 'filled');
        $lines = $eyeNotes[$side] ?? [];
        foreach ($findings as $name => $value) {
            $lines[] = $name.': '.$value;
        }
        if ($lines) {
            $eyes[$label] = $lines;
        }
    }

    $general = array_filter([
        'Pulse' => $pulse,
        'Temperature' => $temperature,
        'Weight' => ($examination?->weight_visible ?? true) ? ($examination?->weight ?? null) : null,
        'Height (feet)' => $heightVisible ? ($examination?->height_feet ?? null) : null,
        'Height (inches)' => $heightVisible ? ($examination?->height_inches ?? null) : null,
        'SpO2' => $examination?->spo2 ?? null,
        'BMI' => $examination?->bmi ?? null,
        'BSA' => $examination?->bsa ?? null,
        'BMR' => $examination?->bmr ?? null,
        'TDEE' => $examination?->tdee ?? null,
        'Activity' => $examination?->activity ?? null,
        'Ideal weight (kg)' => $examination?->ideal_weight ?? null,
        'Ideal BMI' => $examination?->ideal_bmi ?? null,
        'Extra calories' => $examination?->extra_calories ?? null,
        'Target daily calories' => $examination?->target_calories ?? null,
    ], 'filled');
?>

<?php if(filled($prescription->examination) || $eyes || $general): ?>
    <section>
        <h3>O/E (Ocular Findings)</h3>
        <?php if($otherNotes): ?>
            <?php echo $__env->make('prescription::prints.clinical-lines', [
                'text' => implode("\n", $otherNotes),
                'details' => $examinationNotes,
            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>
        <?php $__currentLoopData = $eyes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $findings): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <h4><?php echo e($label); ?>:</h4>
            <?php $__currentLoopData = $findings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $line): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <p><?php echo e($line); ?></p>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php $__currentLoopData = $general; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <p><?php echo e($name); ?>: <?php echo e($value); ?></p>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </section>
<?php endif; ?>
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules/Prescription\resources/views/prints/examination.blade.php ENDPATH**/ ?>