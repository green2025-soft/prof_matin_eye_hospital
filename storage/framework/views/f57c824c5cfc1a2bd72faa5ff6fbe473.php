<?php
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
?>

<section class="app-prescription-section">
    <h3><label for="measurement-search">V/A, IOP, BP &amp; RBS</label></h3>
    <div class="app-prescription-search">
        <select id="measurement-search" multiple>
            <?php $__currentLoopData = $measurements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => [$description, $label]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($key); ?>"><?php echo e($description); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>
    <?php $__errorArgs = ['examination_details'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <div class="invalid-feedback d-block"><?php echo e($message); ?></div>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    <?php $__currentLoopData = $measurements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => [$description, $label, $placeholder]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
            $field = 'examination_details.'.$key;
            $name = 'examination_details['.str_replace('.', '][', $key).']';
            $value = getValue($field, $record);
            $error = $errors->first($field);
            if ($key === 'bp') {
                $name = 'blood_pressure';
                $value = old('blood_pressure', $pressure);
                $error = $errors->first('examination_details.bp_systolic') ?: $errors->first('examination_details.bp_diastolic');
            }
        ?>
        <div class="rx-entry rx-measurement" data-key="<?php echo e($key); ?>" <?php if(blank($value) && !$error): ?> hidden <?php endif; ?>>
            <label for="measure-<?php echo e($loop->index); ?>" title="<?php echo e($description); ?>"><?php echo e($label); ?></label>
            <input id="measure-<?php echo e($loop->index); ?>" name="<?php echo e($name); ?>" placeholder="<?php echo e($placeholder); ?>"
                class="form-control <?php if($error): ?> is-invalid <?php endif; ?>" value="<?php echo e($value); ?>"
                maxlength="<?php echo e($key === 'bp' ? 101 : 50); ?>" autocomplete="off">
            <?php echo $__env->make('prescription::prescriptions.entry-buttons', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php if($error): ?>
                <div class="invalid-feedback d-block"><?php echo e($error); ?></div>
            <?php endif; ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</section>
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules/Prescription\resources/views/prescriptions/measurements.blade.php ENDPATH**/ ?>