
    <div class="rx-pad">
        <div class="rx-pad-actions d-print-none">
            <?php if($queueUrl): ?>
                <a class="btn" href="<?php echo e($queueUrl); ?>">← Chamber Queue</a>
            <?php else: ?>
                <a class="btn" href="<?php echo e($backUrl); ?>">← Prescription List</a>
            <?php endif; ?>
            <?php if($canEdit): ?>
                <a class="btn" href="<?php echo e($editUrl); ?>">Edit</a>
            <?php endif; ?>
            <?php if($glassUrl): ?>
                <a class="btn rx-pad-switch" href="<?php echo e($glassUrl); ?>">Switch to Pad 2 (Glass Rx)</a>
            <?php endif; ?>
            <button class="btn rx-pad-print ms-auto" type="button" data-print
                data-print-config="<?php echo e(htmlJson($printConfiguration)); ?>">
                Print Pad 1 (<?php echo e(strtoupper($paperSize)); ?>)
            </button>
        </div>

        <form class="rx-paper-options d-print-none"
            data-padding-key="rx.padding.<?php echo e($prescription->branch_id); ?>.<?php echo e($prescription->doctor_id); ?>.<?php echo e($paperSize); ?>">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <label class="d-flex align-items-center gap-2 mb-0">
                    <input type="checkbox" class="form-check-input mt-0" id="rx-preprinted" aria-controls="rx-paper-padding">
                    Pre-Printed Paper Mode
                </label>
                <button type="submit" class="btn">Save Padding</button>
            </div>
            <div id="rx-paper-padding" hidden>
                <label for="rx-top-padding" class="mb-0">Header space (mm)</label>
                <input type="number" class="form-control form-control-sm" id="rx-top-padding"
                    min="0" max="100" step="0.5" value="35" required>
            </div>
        </form>

        <article class="<?php echo \Illuminate\Support\Arr::toCssClasses([
            'app-card app-invoice-document app-prescription-document rx-sheet',
            'app-prescription-paper-a5' => $paperSize === 'a5',
            'app-prescription-paper-custom' => $paperSize === 'custom',
        ]); ?>">
            <?php if($showHeader): ?>
                <header class="rx-letterhead">
                    <div lang="bn">
                        <h2><?php echo e($doctor?->bn_name); ?></h2>
                        <p><?php echo e($doctor?->bn_education_degree); ?></p>
                        <p><?php echo e($doctor?->bn_specialist); ?></p>
                        <p><?php echo e($doctor?->bn_current_employment); ?></p>
                        <?php if(filled($doctor?->bn_bmdc_reg)): ?>
                            <b>বিএমডিসি রেজি. <?php echo e($doctor->bn_bmdc_reg); ?></b>
                        <?php endif; ?>
                    </div>
                    <div class="rx-hospital">
                        <p><?php echo e($company['tagline']); ?></p>
                        <?php if($logoUrl): ?>
                            <img src="<?php echo e($logoUrl); ?>" alt="">
                        <?php else: ?>
                            <svg viewBox="0 0 96 30" aria-hidden="true">
                                <path d="M2 15Q48 -9 94 15Q48 39 2 15Z" fill="white" stroke="#0b1b32" stroke-width="1.6"/>
                                <circle cx="48" cy="15" r="11.5" fill="#14243b"/>
                                <circle cx="48" cy="15" r="5.6" fill="#00776f"/>
                                <circle cx="52" cy="11" r="2.3" fill="white"/>
                            </svg>
                        <?php endif; ?>
                        <strong><?php echo e($company['name']); ?></strong>
                    </div>
                    <div class="text-end">
                        <h2><?php echo e($doctor?->name); ?></h2>
                        <p><?php echo e($doctor?->education_degree); ?></p>
                        <p><?php echo e($doctor?->designation); ?></p>
                        <p><?php echo e($doctor?->current_employment); ?></p>
                        <p><?php echo e($doctor?->specialist); ?></p>
                        <?php if(filled($doctor?->bmdc_reg)): ?>
                            <b>BMDC Reg. <?php echo e($doctor->bmdc_reg); ?></b>
                        <?php endif; ?>
                    </div>
                </header>
            <?php endif; ?>

            <div class="rx-record-heading">
                <span><?php echo e($patient?->patient_id); ?></span>
                <strong>Doctor’s Consultation Record</strong>
                <span><?php echo e($referenceNumber); ?></span>
            </div>
            <div class="rx-patient-line">
                <span><b>Name:</b> <?php echo e($patient?->name); ?></span>
                <span><b>Age:</b> <?php echo e(strtr($patientAge, ['y' => ' Y', 'm' => ' M', 'd' => ' D'])); ?>

                    <?php if($patient?->gender): ?>(<?php echo e(ucfirst($patient->gender)); ?>)<?php endif; ?></span>
                <span><b>Visit Date:</b> <?php echo e($entryDate); ?></span>
                <span><b>Serial:</b> <?php echo e(filled($serial) ? '#'.$serial : '—'); ?></span>
            </div>

            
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


            <?php if($chambers || filled($chamberContact)): ?>
                <footer class="rx-chamber-footer">
                    <?php $__currentLoopData = $chambers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $chamber): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <section class="rx-<?php echo e($key); ?>">
                            <h3 class="rx-chamber-label"><?php echo e($chamber['label']); ?></h3>
                            <?php if(filled($chamber['name'])): ?>
                                <h4><?php echo e($chamber['name']); ?></h4>
                            <?php endif; ?>
                            <?php if(filled($chamber['hours'])): ?>
                                <b class="text-decoration-underline">Consultation Hours</b>
                                <p class="app-prescription-text"><?php echo e($chamber['hours']); ?></p>
                            <?php endif; ?>
                            <?php if(filled($chamber['location'])): ?>
                                <p><b>Location:</b> <?php echo e($chamber['location']); ?></p>
                            <?php endif; ?>
                            <?php if(filled($chamber['phone'])): ?>
                                <p><b>Phone:</b> <?php echo e($chamber['phone']); ?></p>
                            <?php endif; ?>
                        </section>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <?php if(filled($chamberContact)): ?>
                        <p class="rx-chamber-contact"><?php echo e($chamberContact); ?></p>
                    <?php endif; ?>
                </footer>
            <?php endif; ?>
        </article>

        <div class="rx-pad-actions d-print-none mt-2">
            <a class="btn" href="<?php echo e($backUrl); ?>">Prescription List</a>
            <?php if($canCreate): ?>
                <a class="btn" href="<?php echo e($copyUrl); ?>">Use as new</a>
            <?php endif; ?>
        </div>
    </div>
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\storage\framework/views/5a48cc5384e6d6d160d9a8e8c04a836f.blade.php ENDPATH**/ ?>