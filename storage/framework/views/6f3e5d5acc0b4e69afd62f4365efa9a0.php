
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
                <h2 class="app-prescription-rx">Rx</h2>
                <ol class="app-prescription-medicine-list">
                    <?php $__empty_1 = true; $__currentLoopData = $medicines; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $medicine): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $type = $dosageTypes[$medicine->dosage_type] ?? null;
                            $dose = trim($medicine->frequency.(filled($medicine->dose) ? ' '.$medicine->dose.' করে' : ''));
                            $duration = trim((string) $medicine->duration);
                            if (preg_match('/^\d+\s+(?:days?|weeks?|months?|years?)$/i', $duration)) {
                                $duration = 'For '.$duration;
                            }
                            $schedule = implode(' • ', array_filter([$dose, $duration], 'filled'));
                            $bangla = implode(' — ', array_filter([$medicine->directions_bn, $medicine->instructions], 'filled'));
                        ?>
                        <li class="rx-medicine-lines">
                            <strong>
                                <?php if($type): ?>
                                    [<?php echo e($type); ?>]
                                <?php endif; ?>
                                <?php echo e($medicine->medicine_name); ?>

                                <?php if(filled($medicine->generic?->name)): ?>
                                    (<?php echo e($medicine->generic->name); ?>)
                                <?php endif; ?>
                                <?php if(filled($medicine->administration_route)): ?>
                                    <span class="rx-medicine-route">— <?php echo e($medicine->administration_route); ?></span>
                                <?php endif; ?>
                            </strong>
                            <?php if(filled($schedule)): ?>
                                <div class="rx-medicine-schedule"><?php echo e($schedule); ?></div>
                            <?php endif; ?>
                            <div lang="bn" <?php if(blank($medicine->directions_bn) && filled($dose)): ?> data-english-dose="<?php echo e($dose); ?>" <?php endif; ?>><?php echo e($bangla); ?></div>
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
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\storage\framework/views/f161547b79d71044765f0b40764b0116.blade.php ENDPATH**/ ?>