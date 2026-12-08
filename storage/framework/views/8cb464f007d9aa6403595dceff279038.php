<?php if($checkout['manualInstructions']): ?>
    <p class="text-break"><?php echo e($checkout['manualInstructions']); ?></p>
<?php endif; ?>

<?php if($checkout['manualMethods'] !== []): ?>
    <div class="mb-2">
        <label class="form-label" for="manual-method">Manual Payment Method</label>
        <select class="<?php echo e(inputClass('manual_method_id', 'form-select')); ?>" id="manual-method" name="manual_method_id"
            required data-manual-method <?php echo e(inputAttrs('manual_method_id', 'manual-method')); ?>>
            <option value="">Select a Method</option>
            <?php $__currentLoopData = $checkout['manualMethods']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $method): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($method['id']); ?>"
                    <?php echo e(getSelected($method['id'], 'manual_method_id', null, $checkout['manualMethods'][0]['id'])); ?>>
                    <?php echo e($method['name']); ?>

                </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <?php $__errorArgs = ['manual_method_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <div class="invalid-feedback d-block" id="manual-method-error"><?php echo e($message); ?></div>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div class="mb-2" data-manual-method-details>
        <?php $__currentLoopData = $checkout['manualMethods']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $method): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div data-manual-method-id="<?php echo e($method['id']); ?>"
                <?php if(getValue('manual_method_id', null, $checkout['manualMethods'][0]['id']) !== $method['id']): ?> hidden <?php endif; ?>>
                <?php if($method['details'] !== []): ?>
                    <table class="table table-bordered">
                        <tbody>
                            <?php $__currentLoopData = $method['details']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $detail): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <th><?php echo e($detail['label']); ?></th>
                                <td style="background: transparent"><?php echo e($detail['value']); ?></td>
                            </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php endif; ?>

<div class="mb-2">
    <label class="form-label" for="submitted_reference">
        Transaction ID / Reference
    </label>
    <input class="<?php echo e(inputClass('submitted_reference')); ?>" id="submitted_reference" name="submitted_reference"
        value="<?php echo e(getValue('submitted_reference')); ?>" maxlength="190" autocomplete="off"
        <?php echo e(inputAttrs('submitted_reference', 'submitted_reference', 'manual-payment-help')); ?>>
    <?php $__errorArgs = ['submitted_reference'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <div class="invalid-feedback d-block" id="submitted_reference-error"><?php echo e($message); ?></div>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</div>

<div class="mb-2">
    <label class="form-label" for="payment-proof">Payment Slip </label>
    <input class="<?php echo e(inputClass('proof')); ?>" id="payment-proof" name="proof" type="file"
        accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
        <?php echo e(inputAttrs('proof', 'payment-proof', 'payment-proof-help')); ?>>
    
    <?php $__errorArgs = ['proof'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <div class="invalid-feedback d-block" id="payment-proof-error"><?php echo e($message); ?></div>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</div>

<div>
    <label class="form-label" for="payment-notes">Payment Note </label>
    <textarea class="<?php echo e(inputClass('notes')); ?>" id="payment-notes" name="notes" rows="1" maxlength="500"
        <?php echo e(inputAttrs('notes', 'payment-notes')); ?>><?php echo e(getValue('notes')); ?></textarea>
    <?php $__errorArgs = ['notes'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <div class="invalid-feedback d-block" id="payment-notes-error"><?php echo e($message); ?></div>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</div>
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules\Core\app\Providers/../../resources/views/invoices/manual-payment-details.blade.php ENDPATH**/ ?>