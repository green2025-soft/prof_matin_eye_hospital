<?php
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
?>

<?php if($vision || $pressures || filled($systolic) || filled($diastolic) || filled($sugar)): ?>
    <section>
        <h3>Vision &amp; IOP</h3>
        <?php $__currentLoopData = $vision; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $line): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <p><?php echo e($line); ?></p>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php if($pressures): ?>
            <p>IOP: <?php echo e(implode(' | ', $pressures)); ?></p>
        <?php endif; ?>
        <?php if(filled($systolic) || filled($diastolic)): ?>
            <p>BP: <?php echo e($systolic ?? '—'); ?>/<?php echo e($diastolic ?? '—'); ?></p>
        <?php endif; ?>
        <?php if(filled($sugar)): ?>
            <p>RBS: <?php echo e($sugar); ?></p>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules/Prescription\resources/views/prints/vision.blade.php ENDPATH**/ ?>