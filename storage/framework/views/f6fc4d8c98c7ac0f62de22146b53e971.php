<?php
    $clinicalField = 'section_details.'.$pickerField.'.'.$clinicalIndex;
    $clinicalName = 'section_details['.$pickerField.']['.$clinicalIndex.']';
    $clinicalErrorId = str_replace('.', '-', $clinicalField);
    $clinicalNameValue = data_get($clinicalItem, 'name');
?>

<div class="app-prescription-clinical-item" data-prefix="<?php echo e($clinicalName); ?>">
    <div class="app-prescription-clinical-item-name">
        <span class="prescription-clinical-item-title"><?php echo e($clinicalNameValue); ?></span>
        <input class="form-control form-control-sm rx-item-name" maxlength="255" aria-label="Item name"
            value="<?php echo e($clinicalNameValue); ?>">
        <input type="hidden" name="<?php echo e($clinicalName); ?>[name]" form="prescription-form"
            value="<?php echo e($clinicalNameValue); ?>">
        <?php $__errorArgs = [$clinicalField.'.name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <span class="invalid-feedback d-block" id="<?php echo e($clinicalErrorId); ?>-name-error"><?php echo e($message); ?></span>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    
    <?php $__currentLoopData = ['duration', 'duration_unit', 'notes', 'name_bn', 'eye']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $detail): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php if(filled($clinicalItem[$detail] ?? null)): ?>
            <input type="hidden" name="<?php echo e($clinicalName); ?>[<?php echo e($detail); ?>]" value="<?php echo e($clinicalItem[$detail]); ?>">
        <?php endif; ?>
        <?php $__errorArgs = [$clinicalField.'.'.$detail];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <span class="invalid-feedback d-block"><?php echo e($message); ?></span>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php echo $__env->make('prescription::prescriptions.entry-buttons', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules/Prescription\resources/views/prescriptions/clinical-item-row.blade.php ENDPATH**/ ?>