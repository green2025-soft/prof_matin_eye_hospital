<?php
    $followUpDate = getValue('follow_up_date', null, $record->follow_up_date?->format('Y-m-d'));
?>

<section class="app-prescription-section" id="prescription-follow-up-section">
    <h3><label for="follow_up_date">Next Follow-up Date</label></h3>
    <div class="rx-entry rx-inline-field">
        <div class="input-group input-group-sm" data-datepicker>
            <input class="<?php echo e(inputClass('follow_up_date')); ?>" id="follow_up_date" name="follow_up_date"
                type="text" inputmode="numeric" autocomplete="off" placeholder="YYYY-MM-DD"
                value="<?php echo e($followUpDate); ?>" data-input <?php echo e(inputAttrs('follow_up_date')); ?>>
            <button class="btn btn-outline-secondary" type="button" data-toggle
                aria-controls="follow_up_date" aria-label="Choose follow-up date" title="Choose follow-up date">
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
            </button>
        </div>
        <?php echo $__env->make('prescription::prescriptions.entry-buttons', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
    <?php $__errorArgs = ['follow_up_date'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <div class="invalid-feedback d-block" id="follow_up_date-error"><?php echo e($message); ?></div>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</section>
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules/Prescription\resources/views/prescriptions/follow-up-field.blade.php ENDPATH**/ ?>