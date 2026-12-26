
    <div class="app-prescription-body">
        <aside class="app-prescription-clinical">
            <?php if($chiefComplaints !== null && ($chiefComplaints->isNotEmpty() || filled($prescription->chief_complaints))): ?>
                <section>
                    <h3>C/C (Chief Complaints)</h3>
                    <?php $__empty_1 = true; $__currentLoopData = $chiefComplaints; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $complaint): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php echo e(trim(getPricriptionLine($complaint))); ?><?php if (! ($loop->last)): ?>,<?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <?php echo e($prescription->chief_complaints); ?>

                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if($showMeasurements): ?>
                <?php echo $__env->make('prescription::prints.vision', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
            <?php if($historyNotes !== null): ?>
                <?php echo $__env->make('prescription::prints.history', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
            <?php if($examinationNotes !== null): ?>
                <?php echo $__env->make('prescription::prints.examination', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
            <?php if($diagnosisNotes !== null): ?>
                <?php echo $__env->make('prescription::prints.selected-notes', [
                    'heading' => 'Dx (Diagnosis)',
                    'className' => '',
                    'text' => $prescription->diagnosis,
                    'details' => $diagnosisNotes,
                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
            <?php if($investigationNotes !== null && ($investigationNotes->isNotEmpty() || filled($prescription->investigations))): ?>
                <section>
                    <h3>Investigations / Tests</h3>
                    <?php $__empty_1 = true; $__currentLoopData = $investigationNotes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $investigation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <p>
                            <?php echo e(trim(getPricriptionLine($investigation))); ?>

                            <?php if(filled($investigation->eye ?? null)): ?>
                                — <?php echo e($investigation->eye); ?>

                            <?php endif; ?>
                        </p>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="app-prescription-text"><?php echo e($prescription->investigations); ?></p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </aside>

        <div class="app-prescription-treatment">
            <?php if($showTreatmentPlan && (filled($prescription->treatment_value)
                || (filled($prescription->treatment_title) && $prescription->treatment_title !== 'Treatment Plan'))): ?>
                <section>
                    <h3><?php echo e($prescription->treatment_title); ?></h3>
                    <p class="app-prescription-text"><?php echo e($prescription->treatment_value); ?></p>
                </section>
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
                            <div class="rx-medicine-schedule"
                                <?php if(blank($dose) && filled($medicine->directions_bn)): ?> data-bangla-dose="<?php echo e($medicine->directions_bn); ?>" <?php endif; ?>><?php echo e($schedule); ?></div>
                            <div lang="bn" <?php if(blank($medicine->directions_bn) && filled($dose)): ?> data-english-dose="<?php echo e($dose); ?>" <?php endif; ?>><?php echo e($bangla); ?></div>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <li class="list-unstyled text-body-secondary">No medicines prescribed.</li>
                    <?php endif; ?>
                </ol>
            <?php endif; ?>

            <?php if($showSurgeryAdvice && filled($prescription->surgery_advice)): ?>
                <section class="rx-surgery">
                    <strong>Surgery / OT Advice:</strong>
                    <span class="app-prescription-text"><?php echo e($prescription->surgery_advice); ?></span>
                </section>
            <?php endif; ?>
            <?php if($adviceNotes !== null && ($adviceNotes->isNotEmpty() || filled($prescription->advice))): ?>
                <section class="rx-advice">
                    <h3>Advice / পরামর্শ</h3>
                    <?php $__empty_1 = true; $__currentLoopData = $adviceNotes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $adviceNote): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <p class="app-prescription-text"><?php echo e(trim(getPricriptionLine($adviceNote))); ?></p>
                        <?php if(filled($adviceNote->name_bn ?? null)): ?>
                            <p class="app-prescription-text" lang="bn"><?php echo e($adviceNote->name_bn); ?></p>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="app-prescription-text"><?php echo e($prescription->advice); ?></p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
            <?php if($showFollowUp): ?>
                <?php echo $__env->make('prescription::prints.follow-up', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
        </div>
    </div>
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\storage\framework/views/e8a771bf7b8593d49111d10397046790.blade.php ENDPATH**/ ?>