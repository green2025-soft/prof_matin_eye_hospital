<div class="modal fade" id="invoice-payment-modal" tabindex="-1" aria-labelledby="invoice-payment-modal-heading"
    aria-hidden="true" data-invoice-payment-modal>
    <div class="modal-dialog">
        <form class="modal-content" action="<?php echo e(route('core.payments.store')); ?>" method="POST" data-invoice-payment-modal-form>
            <?php echo csrf_field(); ?>
            <input type="hidden" name="idempotency_key" value="<?php echo e($idempotencyKey); ?>" data-invoice-payment-idempotency>
            <input type="hidden" name="invoice_id" data-invoice-payment-id>

            <div class="modal-header">
                <h2 class="modal-title h5" id="invoice-payment-modal-heading">Record Invoice Payment</h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger" role="alert" tabindex="-1" data-invoice-payment-error hidden></div>

                <div class="mb-3">
                    <label class="form-label" for="invoice-payment-label">Invoice</label>
                    <input class="form-control" id="invoice-payment-label" type="text" readonly data-invoice-payment-label>
                    <div class="form-text" data-invoice-payment-workspace></div>
                </div>
                <p class="small">Remaining Balance:
                    <strong><span data-invoice-payment-currency></span> <span data-invoice-payment-balance></span></strong>
                </p>
                <div>
                    <label class="form-label" for="invoice-payment-amount">Amount Received</label>
                    <input class="form-control" id="invoice-payment-amount" name="amount" type="text"
                        inputmode="decimal" autocomplete="off" maxlength="13" pattern="[0-9]+(\.[0-9]{1,2})?"
                        aria-describedby="invoice-payment-amount-help invoice-payment-amount-error"
                        title="Use a positive amount with up to 2 decimal places." required data-invoice-payment-amount>
                    <div class="invalid-feedback" id="invoice-payment-amount-error" data-invoice-payment-amount-error hidden></div>
                    <div class="form-text" id="invoice-payment-amount-help">Enter the full balance or a partial payment amount.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" type="submit">Record Payment</button>
            </div>
        </form>
    </div>
</div>
<?php /**PATH D:\laragon\www\laravel_project\prof_matin_eye_hospital\Modules\Core\app\Providers/../../resources/views/invoices/payment-modal.blade.php ENDPATH**/ ?>