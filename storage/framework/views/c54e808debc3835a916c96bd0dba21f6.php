<?php ($invoiceTitle = $invoice->number ? $pageTitle : 'Invoice #'.$invoice->id); ?>

<?php $__env->startSection('title', $invoiceTitle); ?>

<?php $__env->startSection('content'); ?>
    <div class="app-print-hidden">
        <?php echo $__env->make('core::partials.heading', [
            'title' => $invoiceTitle,
            'description' => 'Invoice details and payment history.',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="d-flex flex-wrap gap-2 mb-4">
            <button class="btn btn-warning" type="button" data-print>
                <i class="fa-solid fa-print me-2" aria-hidden="true"></i>
                Print
            </button>
            <?php if($publicInvoiceUrl): ?>
                <a class="btn btn-outline-primary" href="<?php echo e($publicInvoiceUrl); ?>" target="_blank" rel="noopener">
                    Open Public Invoice
                </a>
            <?php endif; ?>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $invoice)): ?>
                <a class="btn btn-outline-secondary" href="<?php echo e(route('core.invoices.edit', $invoice)); ?>">Edit Invoice</a>
            <?php endif; ?>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('issue', $invoice)): ?>
                <form action="<?php echo e(route('core.invoices.issue', $invoice)); ?>" method="POST"
                    data-confirm="Issue this invoice? Its details will become final.">
                    <?php echo csrf_field(); ?>
                    <button class="btn btn-primary" type="submit">Issue</button>
                </form>
            <?php endif; ?>
            <?php if($canRecordPayment): ?>
                <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#invoice-payment-modal"
                    data-invoice-id="<?php echo e($invoice->getKey()); ?>"
                    data-invoice-label="<?php echo e($invoice->number ?: 'Invoice #'.$invoice->getKey()); ?>"
                    data-invoice-workspace="<?php echo e($invoice->tenant->name); ?>"
                    data-invoice-currency="<?php echo e($invoice->currency); ?>"
                    data-invoice-balance="<?php echo e($balance); ?>">
                    Record Payment
                </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="row g-3">
        <div class="col-lg-7">
            <article class="app-card p-3 p-md-4 app-invoice-document" aria-labelledby="invoice-title">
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
                        <span class="app-tag invoice-status"><?php echo e($statusLabel); ?></span>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-sm-6">
                        <h3 class="small  text-uppercase">Bill To</h3>
                        <p class="fw-semibold mb-1"><?php echo e($customer['name']); ?></p>
                        <p class="small mb-0"><?php echo e($customer['address'] ?? ''); ?></p>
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
                    <table class="table app-table align-middle">
                        <thead>
                            <tr>
                                <th scope="col">Description</th>
                                <th class="text-end" scope="col">Quantity</th>
                                <th class="text-end" scope="col">Unit Price</th>
                                <th class="text-end" scope="col">Amount (<?php echo e($invoice->currency); ?>)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="text-break"><?php echo e($item->description); ?></td>
                                    <td class="text-end"><?php echo e($item->quantity); ?></td>
                                    <td class="text-end"><?php echo e(moneyDecimal($item->unit_amount_minor)); ?></td>
                                    <td class="text-end"><?php echo e(moneyDecimal($item->line_total_minor)); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>

                <div class="row justify-content-end">
                    <div class="col-sm-6 col-lg-4">
                        <dl class="mb-0">
                            
                            <div class="d-flex justify-content-between py-2 border-top">
                                <dt>Total</dt>
                                <dd class="fw-semibold mb-0"><?php echo e($invoice->currency); ?> <?php echo e($total); ?></dd>
                            </div>
                            <div class="d-flex justify-content-between py-2">
                                <dt>Paid</dt>
                                <dd class="mb-0"><?php echo e($paid); ?></dd>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-top">
                                <dt>Balance</dt>
                                <dd class="fw-semibold mb-0"><?php echo e($invoice->currency); ?> <?php echo e($balance); ?></dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <?php if($invoice->notes): ?>
                    <div class="border-top mt-4 pt-3">
                        <h3 class="h6">Notes</h3>
                        <p class="small text-break mb-0"><?php echo e($invoice->notes); ?></p>
                    </div>
                <?php endif; ?>
                <?php if($invoice->payment_instructions): ?>
                    <div class="mt-3">
                        <h3 class="h6">Payment Instruction</h3>
                        <p class="small text-break mb-0"><?php echo e($invoice->payment_instructions); ?></p>
                    </div>
                <?php endif; ?>
            </article>
        </div>
        <div class="col-lg-5">

    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('updateDueDate', $invoice)): ?>
        <form class="app-card p-3 p-md-4 mt-4 app-print-hidden" action="<?php echo e(route('core.invoices.due-date', $invoice)); ?>" method="POST">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PATCH'); ?>
            <label class="form-label" for="invoice-due-date">Change Due Date</label>
            <div class="d-flex flex-wrap gap-2">
                <div class="input-group flex-grow-1" data-datepicker>
                    <input class="<?php echo e(inputClass('due_at')); ?>" id="invoice-due-date" name="due_at" type="text"
                        inputmode="numeric" autocomplete="off" placeholder="YYYY-MM-DD"
                        value="<?php echo e(getValue('due_at', null, $invoice->due_at?->toDateString())); ?>" data-input
                        <?php echo e(inputAttrs('due_at', 'invoice-due-date')); ?>>
                    <button class="btn btn-outline-secondary" type="button" data-toggle aria-controls="invoice-due-date"
                        aria-label="Choose due date" title="Choose due date">
                        <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                    </button>
                </div>
                <button class="btn btn-primary" type="submit">Update Due Date</button>
            </div>
            <?php $__errorArgs = ['due_at'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <div class="invalid-feedback d-block" id="invoice-due-date-error"><?php echo e($message); ?></div>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </form>
    <?php endif; ?>

    <?php if($checkout['canPay']): ?>
        <section class="app-card p-3 p-md-4  app-print-hidden" aria-labelledby="payment-title">
            <h2 class="h5" id="payment-title">Pay This Invoice</h2>
            <p class="text-secondary small">Amount Due: <strong><?php echo e($invoice->currency); ?> <?php echo e($balance); ?></strong></p>

            <?php if($checkout['activeAttempt'] && $checkout['activeAttempt']['provider'] === 'manual'): ?>
                <p class="mb-2"><?php echo e($checkout['activeAttempt']['message']); ?></p>
                <p class="small">Extra Charge: <?php echo e($invoice->currency); ?> <?php echo e($checkout['activeAttempt']['extraCharge']); ?> · Total Payment: <strong><?php echo e($invoice->currency); ?> <?php echo e($checkout['activeAttempt']['total']); ?></strong></p>
                <?php if($checkout['activeAttempt']['reference']): ?>
                    <p class="small mb-0">Reference: <?php echo e($checkout['activeAttempt']['reference']); ?></p>
                <?php endif; ?>
            <?php else: ?>
                <?php if($checkout['activeAttempt']): ?>
                    <p class="mb-2"><?php echo e($checkout['activeAttempt']['message']); ?></p>
                    <p class="small">Extra Charge: <?php echo e($invoice->currency); ?> <?php echo e($checkout['activeAttempt']['extraCharge']); ?> · Total Payment: <strong><?php echo e($invoice->currency); ?> <?php echo e($checkout['activeAttempt']['total']); ?></strong></p>
                    <?php if($checkout['activeAttempt']['canCheck']): ?>
                        <p class="form-text mb-0">You can start another gateway payment now. Successful gateway payments are recorded automatically.</p>
                        <form class="d-none" action="<?php echo e(route('tenantcore.billing.checkouts.status', [$invoice, $checkout['activeAttempt']['id']])); ?>"
                            method="POST" data-checkout-auto-status data-attempt-id="<?php echo e($checkout['activeAttempt']['id']); ?>" aria-hidden="true">
                            <?php echo csrf_field(); ?>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if($checkout['providers'] !== []): ?>
                <form action="<?php echo e($checkout['checkoutAction']); ?>" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label" for="provider">Payment method</label>
                            <select class="<?php echo e(inputClass('provider', 'form-select')); ?>" id="provider" name="provider" required data-payment-provider <?php echo e(inputAttrs('provider')); ?>>
                                <?php $__currentLoopData = $checkout['providers']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $method): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($value); ?>" data-extra-charge-percent="<?php echo e($method['extraChargePercent']); ?>"
                                        data-extra-charge="<?php echo e($method['extraCharge']); ?>" data-total="<?php echo e($method['total']); ?>"
                                        <?php echo e(getSelected($value, 'provider', null, $checkout['defaultProvider'])); ?>>
                                        <?php echo e($method['label']); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <?php $__errorArgs = ['provider'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <div class="invalid-feedback" id="provider-error"><?php echo e($message); ?></div>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="payment-amount">Amount to Pay</label>
                            <input class="<?php echo e(inputClass('amount')); ?>" id="payment-amount" name="amount" type="text"
                                inputmode="decimal" value="<?php echo e(getValue('amount', null, $balance)); ?>" min="0.01"
                                max="<?php echo e($balance); ?>" required data-payment-amount data-payment-balance="<?php echo e($balance); ?>"
                                <?php echo e(inputAttrs('amount', 'payment-amount')); ?>>
                            <?php $__errorArgs = ['amount'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <div class="invalid-feedback d-block" id="amount-error"><?php echo e($message); ?></div>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div class="col-12" data-manual-payment-fields>
                            <?php echo $__env->make('core::invoices.manual-payment-details', ['checkout' => $checkout], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        </div>
                        <div class="col-12">
                            <p class="small mb-1">Payment Gateway Fees: <?php echo e($invoice->currency); ?> <span data-payment-extra-charge><?php echo e($checkout['providers'][$checkout['defaultProvider']]['extraCharge']); ?></span></p>
                            <p class="fw-semibold">Total Payment: <?php echo e($invoice->currency); ?> <span data-payment-total><?php echo e($checkout['providers'][$checkout['defaultProvider']]['total']); ?></span></p>
                            <button class="btn btn-primary" type="submit">Payment</button>
                        </div>
                    </div>
                </form>
                <?php else: ?>
                    <p class="mb-0 text-secondary">No payment methods are enabled. Contact the platform administrator.</p>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if($payments->isNotEmpty()): ?>
        <section class="app-card mt-4 overflow-hidden" data-print>
            <div class="app-card-heading px-3 py-3 border-bottom">
                <h2 class="h6 mb-0">Recent payments (latest 20)</h2>
            </div>
            <div class="table-responsive">
                <table class="table app-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Provider</th>
                            <th scope="col">Reference</th>
                            <th class="text-end" scope="col">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $payment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><?php echo e($payment->paid_at->format('d M Y')); ?></td>
                                <td><?php echo e($payment->method ?: $payment->provider); ?></td>
                                <td class="text-break"><?php echo e($payment->provider_reference ?? '-'); ?></td>
                                <td class="text-end">
                                    <?php echo e($invoice->currency); ?> <?php echo e(moneyDecimal($payment->amount_minor + $payment->extra_charge_minor)); ?>

                                    <div class="small text-body-secondary">Invoice <?php echo e(moneyDecimal($payment->amount_minor)); ?> + extra <?php echo e(moneyDecimal($payment->extra_charge_minor)); ?></div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <?php if($canRecordPayment): ?>
        <?php echo $__env->make('core::invoices.payment-modal', ['idempotencyKey' => $paymentIdempotencyKey], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?>
        </div>

    </div>




    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('delete', $invoice)): ?>
        <form class="app-card p-3 p-md-4 mt-4 app-print-hidden" action="<?php echo e(route('core.invoices.destroy', $invoice)); ?>"
            method="POST" data-confirm="Delete this unpaid invoice and its line items?">
            <?php echo csrf_field(); ?>
            <?php echo method_field('DELETE'); ?>
            <button class="btn btn-outline-danger" type="submit">Delete Invoice</button>
        </form>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('core::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules\Core\app\Providers/../../resources/views/invoices/show.blade.php ENDPATH**/ ?>