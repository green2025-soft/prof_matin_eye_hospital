<div class="table-responsive">
    <table class="table app-table align-middle mb-0">
        <thead>
            <tr>
                <th scope="col">Invoice</th>
                <th scope="col">Date</th>
                <th scope="col">Bill Period</th>
                <?php if($showWorkspace): ?>
                    <th scope="col">Workspace</th>
                <?php endif; ?>
                <th scope="col">Status</th>
                <th class="text-end" scope="col">Total</th>
                <th class="text-end" scope="col">Balance</th>
                <th class="text-end" scope="col">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <th scope="row">
                        <a href="<?php echo e(route($invoiceRoutePrefix.'.show', $invoice)); ?>">
                            <?php echo e($invoice->number ?: 'Invoice #'.$invoice->id); ?>

                        </a>
                    </th>
                    <td scope="row">
                         <?php echo e($invoice->created_at->format('d M Y')); ?>

                    </td>
                    <td class="text-nowrap">
                        <?php echo e($invoice->period_start?->format('F, Y') ?? '—'); ?>

                    </td>
                    <?php if($showWorkspace): ?>
                        <td><?php echo e($invoice->tenant->name); ?></td>
                    <?php endif; ?>

                    <td>
                        <span class="app-tag"><?php echo e($invoice->displayStatus()); ?></span>
                    </td>
                    <td class="text-end text-nowrap"><?php echo e($invoice->currency); ?> <?php echo e($invoice->total_amount); ?></td>
                    <td class="text-end text-nowrap"><?php echo e($invoice->balance_amount); ?></td>
                    <td class="text-end">
                        <div class="d-flex justify-content-end gap-2 text-nowrap">
                            <a
                                class="btn btn-outline-secondary btn-sm app-action-button"
                                href="<?php echo e(route($invoiceRoutePrefix.'.show', $invoice)); ?>"
                                aria-label="View invoice <?php echo e($invoice->number ?: $invoice->id); ?>"
                                title="View invoice"
                            >
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </a>
                            <?php if($showWorkspace && $canRecordPayment && $invoice->isPayable() && $invoice->outstandingMinor() > 0): ?>
                                <button class="btn btn-outline-success app-action-button app-invoice-payment-action" type="button"
                                    data-bs-toggle="modal" data-bs-target="#invoice-payment-modal"
                                    data-invoice-id="<?php echo e($invoice->getKey()); ?>"
                                    data-invoice-label="<?php echo e($invoice->number ?: 'Invoice #'.$invoice->getKey()); ?>"
                                    data-invoice-workspace="<?php echo e($invoice->tenant->name); ?>"
                                    data-invoice-currency="<?php echo e($invoice->currency); ?>"
                                    data-invoice-balance="<?php echo e($invoice->balance_amount); ?>"
                                    aria-label="Record payment for invoice <?php echo e($invoice->number ?: $invoice->getKey()); ?>"
                                    title="Record payment">
                                    <i class="fa-solid fa-money-bill-wave" aria-hidden="true"></i>
                                </button>
                            <?php endif; ?>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('issue', $invoice)): ?>
                                <form action="<?php echo e(route('core.invoices.issue', $invoice)); ?>" method="POST" data-confirm="Issue this invoice? Its details will become final.">
                                    <?php echo csrf_field(); ?>
                                    <button class="btn btn-outline-primary btn-sm" type="submit">Issue</button>
                                </form>
                            <?php endif; ?>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $invoice)): ?>
                                <a class="btn btn-outline-secondary btn-sm" href="<?php echo e(route('core.invoices.edit', $invoice)); ?>">Edit</a>
                            <?php endif; ?>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('delete', $invoice)): ?>
                                <form action="<?php echo e(route('core.invoices.destroy', $invoice)); ?>" method="POST"
                                    data-confirm="Delete this unpaid invoice and its line items?">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('DELETE'); ?>
                                    <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</div>
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules\Core\app\Providers/../../resources/views/invoices/table.blade.php ENDPATH**/ ?>