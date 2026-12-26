<?php
    $noteValue = getValue($noteField, $record);
?>

<section class="app-prescription-section" id="prescription-<?php echo e($noteField); ?>-section">
    <h3><?php echo e($noteLabel); ?></h3>
    <div class="app-prescription-search">
        <?php echo $__env->make('prescription::prescriptions.preset-search', ['pickerField' => $noteField], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
    <?php echo $__env->make('prescription::prescriptions.preset-picker', [
        'pickerField' => $noteField,
        'pickerValue' => $noteValue,
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('prescription::prescriptions.clinical-items', ['pickerField' => $noteField], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</section>
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules/Prescription\resources/views/prescriptions/note-field.blade.php ENDPATH**/ ?>