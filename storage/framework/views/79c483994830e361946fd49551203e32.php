
    <div class="app-prescription-body">
        <aside class="app-prescription-clinical">
            <?php if($chiefComplaints?->isNotEmpty()): ?>
            <section>
                <h3>C/C :</h3>
                <ul>
                    <?php $__currentLoopData = $chiefComplaints; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $chiefComplaint): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><?php echo e(getPricriptionLine($chiefComplaint)); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </section>
            <?php endif; ?>

            <?php if($historyNotes !== null): ?>
                <?php echo $__env->make('prescription::prints.history', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
            <?php if($showMeasurements || $examinationNotes !== null): ?>
                <?php echo $__env->make('prescription::prints.examination', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
            <?php if($investigationNotes?->isNotEmpty()): ?>
                <section class="investigation-section">
                    <h3>Investigation :</h3>
                    <ul>
                        <?php $__currentLoopData = $investigationNotes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $investigation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><?php echo e(getPricriptionLine($investigation)); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </section>
            <?php endif; ?>
            <?php if($diagnosisNotes !== null): ?>
                <?php echo $__env->make('prescription::prints.selected-notes', [
                    'heading' => 'Diagnosis :',
                    'className' => '',
                    'text' => $prescription->diagnosis,
                    'details' => $diagnosisNotes,
                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
        </aside>

        <div class="app-prescription-treatment">
            <?php if($showTreatmentPlan && $prescription->treatment_title): ?>
                <dl class="row g-1 mb-2">
                    <dt class="col-4 text-break"><?php echo e($prescription->treatment_title); ?></dt>
                    <dd class="col-8 app-prescription-text mb-0"><?php echo e($prescription->treatment_value ? ':' : ''); ?> <?php echo e($prescription->treatment_value); ?></dd>
                </dl>
            <?php endif; ?>

            <?php if($medicines !== null): ?>
                <h5><i class="fa-solid fa-prescription" aria-hidden="true"></i></h5>
                <ol class="app-prescription-medicine-list">

                    <?php $__empty_1 = true; $__currentLoopData = $medicines; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $medicine): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <li>
                            <h3>
                                <?php echo e($medicine->medicine_name); ?>

                                <?php if(filled($medicine->generic?->name)): ?>
                                    <span class="fw-normal">(<?php echo e($medicine->generic->name); ?>)</span>
                                <?php endif; ?>
                                <?php if(filled($medicine->administration_route)): ?>
                                    <span> — <?php echo e($medicine->administration_route); ?></span>
                                <?php endif; ?>
                            </h3>
                            <p class="app-prescription-text"><?php echo e($medicine->frequency); ?> <?php echo e($medicine->dose ? $medicine->dose.' করে, ' : ''); ?><?php echo e($medicine->instructions ? $medicine->instructions.', ' : ''); ?><?php echo e($medicine->duration); ?>।</p>
                            <?php if(filled($medicine->directions_bn)): ?>
                                <p class="app-prescription-text" lang="bn"><?php echo e($medicine->directions_bn); ?></p>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <li class="list-unstyled text-body-secondary">No medicines prescribed.</li>
                    <?php endif; ?>
                </ol>
            <?php endif; ?>

            <?php if($adviceNotes?->isNotEmpty()): ?>
                <section>
                    <h3><u>Advice:</u></h3>
                    <ul>
                        <?php $__currentLoopData = $adviceNotes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $adviceNote): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><?php echo e(getPricriptionLine($adviceNote)); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </section>
            <?php endif; ?>
            <?php if($showSurgeryAdvice && filled($prescription->surgery_advice)): ?>
                <section>
                    <h3>Surgery / OT Advice</h3>
                    <p class="app-prescription-text"><?php echo e($prescription->surgery_advice); ?></p>
                </section>
            <?php endif; ?>
            <?php if($showFollowUp): ?>
                <?php echo $__env->make('prescription::prints.follow-up', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
        </div>
    </div>
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\storage\framework/views/af9217c2c88cf9e7d12579ebb30bb5d7.blade.php ENDPATH**/ ?>