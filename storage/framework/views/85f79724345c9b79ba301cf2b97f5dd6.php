

<?php $__env->startSection('title', $pageTitle); ?>

<?php $__env->startSection('content'); ?>
    <div class="app-prescription-workspace d-flex flex-column">
        <div class="app-page-heading flex-shrink-0 mb-0">
            <h1 class="h4 mb-0"><?php echo e($pageTitle); ?></h1>
            <div class="d-flex flex-wrap gap-2">

                <a class="btn btn-outline-success " href="<?php echo e(route($routePrefix.'.index')); ?>">
                    <i class="fa-solid fa-clock-rotate-left me-2" aria-hidden="true"></i>Prescription List
                </a>
            </div>
        </div>

        <form class="d-flex flex-column" id="prescription-form" action="<?php echo e($formAction); ?>" method="POST">
            <?php echo csrf_field(); ?>
            <?php if($formMethod !== 'POST'): ?>
                <?php echo method_field($formMethod); ?>
            <?php endif; ?>

            <div class="app-card app-prescription-editor d-flex flex-column overflow-hidden">

                <div class="app-prescription-editor-identity flex-shrink-0">
                    <?php echo $__env->make('prescription::partials.identity', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>

                <div class="app-prescription-editor-body row g-0 flex-nowrap flex-grow-1">
                    <aside class="app-prescription-editor-notes col-12 col-lg overflow-auto" id="prescription-notes-pane">
                        <?php if($settings['general_measurements_enabled']): ?>
                            <?php echo $__env->make('prescription::prescriptions.measurements', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php endif; ?>
                        <?php if($settings['general_chief_complaints_enabled']): ?>
                            <?php echo $__env->make('prescription::prescriptions.note-field', [
                                'noteField' => 'chief_complaints',
                                'noteLabel' => 'C/C (Chief Complaints)',
                                'hint' => 'Click or search complaint...',
                            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php endif; ?>
                        <?php if($settings['general_examination_enabled']): ?>
                            <?php echo $__env->make('prescription::prescriptions.note-field', [
                                'noteField' => 'examination',
                                'noteLabel' => 'O/E (Ocular Findings)',
                                'hint' => 'Click or search OD/OS finding...',
                            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php endif; ?>
                        <?php if($settings['general_diagnosis_enabled']): ?>
                            <?php echo $__env->make('prescription::prescriptions.note-field', [
                                'noteField' => 'diagnosis',
                                'noteLabel' => 'Dx (Diagnosis)',
                                'hint' => 'Click or search diagnosis...',
                            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php endif; ?>
                        <?php if($settings['general_investigations_enabled']): ?>
                            <?php echo $__env->make('prescription::prescriptions.investigations-field', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php endif; ?>
                        <?php if($settings['general_advice_enabled']): ?>
                            <?php echo $__env->make('prescription::prescriptions.note-field', [
                                'noteField' => 'advice',
                                'noteLabel' => 'Advice / পরামর্শ',
                                'hint' => 'Search advice (EN / বাংলা)...',
                            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            <template id="rx-advice-bangla">
                                <input class="form-control form-control-sm rx-item-extra" type="text"
                                    lang="bn" maxlength="255" placeholder="বাংলা" aria-label="Advice (BN)">
                            </template>
                        <?php endif; ?>

                        <?php if($settings['general_surgery_advice_enabled']): ?>
                            <section class="app-prescription-section">
                                <h3><label for="surgery_advice">Surgery / OT Advice (Optional)</label></h3>
                                <div class="rx-entry rx-inline-field">
                                    <textarea class="<?php echo e(inputClass('surgery_advice')); ?>" id="surgery_advice"
                                        name="surgery_advice" rows="1" maxlength="5000"
                                        placeholder="e.g. Phaco + IOL (RE)"><?php echo e(getValue('surgery_advice', $record)); ?></textarea>
                                    <strong class="rx-summary-label">Surgery / OT Advice:</strong>
                                    <?php echo $__env->make('prescription::prescriptions.entry-buttons', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                </div>
                                <?php $__errorArgs = ['surgery_advice'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <div class="invalid-feedback d-block"><?php echo e($message); ?></div>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </section>
                        <?php endif; ?>
                        <?php if($settings['general_follow_up_enabled']): ?>
                            <?php echo $__env->make('prescription::prescriptions.follow-up-field', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php endif; ?>
                    </aside>

                    <section class="app-prescription-editor-treatment col-12 col-lg d-flex flex-column position-relative overflow-auto"
                        id="prescription-treatment-pane">
                        <img class="app-prescription-watermark" src="<?php echo e(asset('prescription-bg.png')); ?>"
                            width="500" height="500" alt="">
                        <?php if($settings['general_treatment_plan_enabled']): ?>
                            <div class="row g-2 align-items-start mb-3">
                                <div class="col-4 col-md-4">
                                    <label class="form-label" for="treatment_title"><b>Title</b></label>
                                    <input class="<?php echo e(inputClass('treatment_title')); ?>" id="treatment_title" type="text"
                                        name="treatment_title" maxlength="255"
                                        value="<?php echo e(getValue('treatment_title', $record, 'Treatment Plan')); ?>"
                                        <?php echo e(inputAttrs('treatment_title', 'treatment_title')); ?>>
                                    <?php $__errorArgs = ['treatment_title'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                        <div class="invalid-feedback d-block" id="treatment_title-error"><?php echo e($message); ?></div>
                                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div class="col-8 col-md-8">
                                    <label class="form-label" for="treatment_value"><b>Value</b></label>
                                    <textarea class="<?php echo e(inputClass('treatment_value')); ?>" id="treatment_value"
                                        name="treatment_value" rows="1"
                                        <?php echo e(inputAttrs('treatment_value', 'treatment_value')); ?>><?php echo e(getValue('treatment_value', $record)); ?></textarea>
                                    <?php $__errorArgs = ['treatment_value'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                        <div class="invalid-feedback d-block" id="treatment_value-error"><?php echo e($message); ?></div>
                                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if($settings['general_medicines_enabled']): ?>
                            <?php echo $__env->make('prescription::prescriptions.medicines', [
                                'medicineRows' => $hasOldMedicines ? $medicineInputs : $record->medicines,
                            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php endif; ?>
                        <span class="app-prescription-pad-signature align-self-end pt-3 mt-auto">Signature</span>
                    </section>
                </div>
            </div>

            <div class="app-prescription-editor-actions d-flex flex-shrink-0 flex-wrap justify-content-end gap-2">
                <a class="btn btn-warning" href="<?php echo e(route($routePrefix.'.index')); ?>">Cancel</a>
                <button class="btn btn-primary px-4" type="submit">
                    <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i><?php echo e($submitLabel); ?>

                </button>
            </div>
        </form>
    </div>

    <?php if($canCreatePatient): ?>
        <?php echo $__env->make('hospital::patients.modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?>

    <?php if($settings['general_medicines_enabled']): ?>
        <template id="prescription-medicine-template">
            <?php echo $__env->make('prescription::prescriptions.medicine-row', ['medicineIndex' => '__INDEX__', 'medicine' => []], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </template>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('core::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules/Prescription\resources/views/prescriptions/form.blade.php ENDPATH**/ ?>