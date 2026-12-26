<?php $__env->startSection('title', $documentTitle.' '.$referenceNumber); ?>

<?php $__env->startSection('content'); ?>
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

            <?php echo $__env->yieldContent('prescription-content'); ?>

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
<?php $__env->stopSection(); ?>

<?php echo $__env->make('core::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules/Prescription\resources/views/prints/consultation.blade.php ENDPATH**/ ?>