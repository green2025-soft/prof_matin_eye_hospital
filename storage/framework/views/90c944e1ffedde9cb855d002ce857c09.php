<section class="app-prescription-section" id="prescription-investigations-section">
    <h3>Investigations / Tests</h3>
    <div class="app-prescription-search">
        <?php echo $__env->make('prescription::prescriptions.picker-search', ['pickerField' => 'investigations', 'hint' => 'Click or search eye / lab test...'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
    <?php echo $__env->make('prescription::prescriptions.picker', [
        'pickerField' => 'investigations',
        'pickerValue' => getValue('investigations', $record),
        'pickerUrl' => route('hospital.investigations.options'),
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('prescription::prescriptions.clinical-items', ['pickerField' => 'investigations'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <template id="rx-investigation-eye">
        <select class="form-select form-select-sm rx-item-extra" aria-label="Eye">
            <option value="" hidden>Eye</option>
            <?php $__currentLoopData = $investigationEyes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $eye): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($eye); ?>"><?php echo e($eye); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </template>
</section>
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules/Prescription\resources/views/prescriptions/investigations-field.blade.php ENDPATH**/ ?>