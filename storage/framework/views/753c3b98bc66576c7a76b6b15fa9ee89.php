<?php $__env->startSection('title', $pageTitle); ?>

<?php $__env->startSection('content'); ?>
    <div class="app-public-invoice">
        

        <div class="row g-3">
            <div class="col-lg-7">
                <section class="app-card p-3 p-md-4" aria-labelledby="public-invoice-heading">
                <div class="d-flex flex-wrap justify-content-between gap-4 border-bottom pb-4 mb-4">
                    <div>
                        <h2 class="h5" id="invoice-title"><?php echo e($merchant['name']); ?></h2>
                        <?php if($merchant['address'] ?? ''): ?>
                            <p class="small mb-1 text-break"><?php echo e($merchant['address']); ?></p>
                        <?php endif; ?>
                        <p class="small mb-1">
                            <?php echo e($merchant['email'] ?? ''); ?>

                            <?php if($merchant['phone'] ?? ''): ?>
                                <span class="ms-2"><?php echo e($merchant['phone']); ?></span>
                            <?php endif; ?>
                        </p>
                        <?php if($merchant['tax_id'] ?? ''): ?>
                            <p class="small mb-0">Tax ID: <?php echo e($merchant['tax_id']); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="text-md-end">
                        <h2 class="h4">INVOICE</h2>
                        <p class="fw-semibold mb-1"><?php echo e($invoice->number ?: 'Invoice #'.$invoice->id); ?></p>
                        <span class="app-tag"><?php echo e($statusLabel); ?></span>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-sm-6">
                        <h3 class="small text-uppercase">Bill To</h3>
                        <p class="fw-semibold mb-1"><?php echo e($customer['name']); ?></p>
                        <p class="fw-semibold mb-0"><?php echo e($invoice?->tenant?->address??''); ?></p>
                        <p class="small mb-0"><?php echo e($customer['email'] ?? ''); ?></p>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <p class="small mb-1">Issued: <?php echo e($issuedDate ?? 'Not issued'); ?></p>
                        <p class="small mb-1">Due: <?php echo e($dueDate ?? 'Not specified'); ?></p>
                        <?php if($periodLabel): ?>
                            <p class="small mb-0">Period: <?php echo e($periodLabel); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                    <div class="table-responsive">
                        <table class="table app-table app-public-invoice-table align-middle mb-0">
                            <colgroup>
                                <col>
                                <col>
                                <col>
                                <col>
                            </colgroup>
                        <thead>
                            <tr>
                                <th scope="col">Description</th>
                                <th class="text-end" scope="col">Qty</th>
                                <th class="text-end" scope="col">Unit Price</th>
                                <th class="text-end" scope="col">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $invoice->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td><?php echo e($item->description); ?></td>
                                    <td class="text-end"><?php echo e($item->quantity); ?></td>
                                    <td class="text-end text-nowrap"><?php echo e($invoice->currency); ?> <?php echo e(moneyDecimal($item->unit_amount_minor)); ?></td>
                                    <td class="text-end text-nowrap"><?php echo e($invoice->currency); ?> <?php echo e(moneyDecimal($item->line_total_minor)); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                        <tfoot>
                            
                            <tr><th colspan="3" class="text-end">Total</th><td class="text-end text-nowrap"><?php echo e($invoice->currency); ?> <?php echo e($total); ?></td></tr>
                            <tr><th colspan="3" class="text-end">Paid</th><td class="text-end text-nowrap"><?php echo e($invoice->currency); ?> <?php echo e($paid); ?></td></tr>
                            <tr><th colspan="3" class="text-end">Due</th><td class="text-end text-nowrap fw-semibold"><?php echo e($invoice->currency); ?> <?php echo e($balance); ?></td></tr>
                        </tfoot>
                        </table>
                    </div>
                </section>
            </div>

            <div class="col-lg-5">
            <?php if(session('status')): ?>
                <div class="alert alert-success" role="status"><?php echo e(session('status')); ?></div>
            <?php endif; ?>

            <?php if($checkout['canPay']): ?>
                <section class="app-card p-3 p-md-4" aria-labelledby="public-payment-heading">
                    <h2 class="h5" id="public-payment-heading">Pay Invoice</h2>
                    <p class="text-body-secondary">Outstanding Balance: <strong><?php echo e($invoice->currency); ?> <?php echo e($balance); ?></strong></p>

                    <?php if($checkout['activeAttempt'] && $checkout['activeAttempt']['provider'] === 'manual'): ?>
                        <p class="mb-2"><?php echo e($checkout['activeAttempt']['message']); ?></p>
                        <p class="small">Extra charge: <?php echo e($invoice->currency); ?> <?php echo e($checkout['activeAttempt']['extraCharge']); ?>

                            · Total payment: <strong><?php echo e($invoice->currency); ?> <?php echo e($checkout['activeAttempt']['total']); ?></strong></p>
                    <?php else: ?>
                        <?php if($checkout['activeAttempt']): ?>
                            <p class="mb-2"><?php echo e($checkout['activeAttempt']['message']); ?></p>
                            <p class="small">Extra charge: <?php echo e($invoice->currency); ?> <?php echo e($checkout['activeAttempt']['extraCharge']); ?>

                                · Total payment: <strong><?php echo e($invoice->currency); ?> <?php echo e($checkout['activeAttempt']['total']); ?></strong></p>
                        <?php endif; ?>
                        <?php if($checkout['activeAttempt'] && $checkout['activeAttempt']['canCheck']): ?>
                            <p class="form-text mb-0">You can start another gateway payment now. Successful gateway payments are recorded automatically.</p>
                            <form class="d-none" action="<?php echo e(route('core.public-invoices.checkout-status', [$token, $checkout['activeAttempt']['id']])); ?>"
                                method="POST" data-checkout-auto-status data-attempt-id="<?php echo e($checkout['activeAttempt']['id']); ?>" aria-hidden="true">
                                <?php echo csrf_field(); ?>
                            </form>
                        <?php endif; ?>
                        <?php if($checkout['providers'] !== []): ?>
                            <form action="<?php echo e($checkout['checkoutAction']); ?>" method="POST" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>
                            <div class="mb-3">
                                <label class="form-label" for="public-payment-amount">Amount to Pay</label>
                                <input class="<?php echo e(inputClass('amount')); ?>" id="public-payment-amount" name="amount" type="text"
                                    inputmode="decimal" value="<?php echo e(getValue('amount', null, $balance)); ?>" required
                                    data-payment-amount data-payment-balance="<?php echo e($balance); ?>" <?php echo e(inputAttrs('amount', 'public-payment-amount')); ?>>
                                <?php $__errorArgs = ['amount'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback d-block" id="amount-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="public-payment-provider">Payment Method</label>
                                <select class="<?php echo e(inputClass('provider', 'form-select')); ?>" id="public-payment-provider"
                                    name="provider" required data-payment-provider <?php echo e(inputAttrs('provider')); ?>>
                                    <?php $__currentLoopData = $checkout['providers']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $method): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($value); ?>" data-extra-charge-percent="<?php echo e($method['extraChargePercent']); ?>"
                                            <?php echo e(getSelected($value, 'provider', null, $checkout['defaultProvider'])); ?>>
                                            <?php echo e($method['label']); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <?php $__errorArgs = ['provider'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback d-block" id="provider-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                            <div class="mb-3" data-manual-payment-fields>
                                <?php echo $__env->make('core::invoices.manual-payment-details', ['checkout' => $checkout], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            </div>
                            <p class="small mb-1">Payment Gateway Fees: <?php echo e($invoice->currency); ?> <span data-payment-extra-charge><?php echo e($checkout['providers'][$checkout['defaultProvider']]['extraCharge']); ?></span></p>
                            <p class="fw-semibold">Total Payment: <?php echo e($invoice->currency); ?> <span data-payment-total><?php echo e($checkout['providers'][$checkout['defaultProvider']]['total']); ?></span></p>
                            <button class="btn btn-primary" type="submit">Payment</button>
                            </form>
                        <?php else: ?>
                            <p class="mb-0 text-body-secondary">No payment methods are currently available.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            <?php else: ?>
                <section class="app-card p-3 p-md-4" aria-live="polite">
                    <h2 class="h5"><?php echo e($invoice->status === \Modules\Core\Models\Invoice::STATUS_PAID ? 'Payment Complete' : 'Invoice Balance'); ?></h2>
                    <p class="mb-0"><?php echo e($invoice->status === \Modules\Core\Models\Invoice::STATUS_PAID ? 'This invoice is fully paid. Online payment is disabled.' : 'There is no outstanding amount to pay.'); ?></p>
                </section>
            <?php endif; ?>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('core::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules\Core\app\Providers/../../resources/views/invoices/public.blade.php ENDPATH**/ ?>