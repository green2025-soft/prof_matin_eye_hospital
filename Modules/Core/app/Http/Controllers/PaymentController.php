<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Core\Helpers\Money;
use Modules\Core\Http\Requests\ListRequest;
use Modules\Core\Http\Requests\PaymentRequest;
use Modules\Core\Http\Requests\SelectorRequest;
use Modules\Core\Models\Account;
use Modules\Core\Models\Invoice;
use Modules\Core\Models\Payment;
use Modules\Core\Services\PaymentService;

class PaymentController extends BaseController
{
    protected string $model = Payment::class;

    protected string $title = 'Payment';

    protected string $service = PaymentService::class;

    protected string $views = 'core::payments';

    protected string $parameter = 'payment';

    public function index(ListRequest $request): View
    {
        return $this->listData($request);
    }

    public function store(PaymentRequest $request): RedirectResponse|JsonResponse
    {
        return $this->saveData($request, $request->expectsJson());
    }

    public function invoiceOptions(SelectorRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $query = Invoice::with('tenant:id,name')
            ->whereIn('status', [Invoice::STATUS_ISSUED, Invoice::STATUS_PARTIALLY_PAID])
            ->whereNotNull('issued_at')
            ->whereColumn('paid_minor', '<', 'total_minor');
        $search = trim($filters['search'] ?? '');

        if ($search !== '') {
            $escaped = addcslashes($search, '\\%_');
            $query->where(function (Builder $invoices) use ($escaped, $search): void {
                $invoices->whereLike('number', $escaped.'%')
                    ->orWhereHas('tenant', fn (Builder $tenants) => $tenants->whereLike('name', $escaped.'%'));

                if (ctype_digit($search)) {
                    $invoices->orWhere('id', 'like', $escaped.'%');
                }
            });
        }

        $invoices = $query
            ->orderByDesc('id')
            ->simplePaginate(20, ['id', 'tenant_id', 'number', 'currency', 'total_minor', 'paid_minor'], 'page', $filters['page'] ?? 1);
        $results = $invoices->getCollection()
            ->map(fn (Invoice $invoice): array => [
                'id' => $invoice->getKey(),
                'text' => ($invoice->number ?: 'Invoice #'.$invoice->getKey())
                    .' — '.$invoice->tenant->name
                    .' — '.$invoice->currency.' '.Money::decimal($invoice->outstandingMinor()).' due',
            ]);

        return response()->json([
            'results' => $results,
            'pagination' => ['more' => $invoices->hasMorePages()],
        ]);
    }

    public function show(Payment $payment): View
    {
        Gate::authorize('view', $payment);
        $payment->load('invoice');
        $invoice = $payment->invoice;

        $data = [
            'payment' => $payment,
            'pageTitle' => 'Payment #'.$payment->getKey(),
            'invoiceLabel' => $invoice?->number ?: 'Invoice #'.$payment->invoice_id,
            'amount' => Money::decimal($payment->amount_minor),
            'extraCharge' => Money::decimal($payment->extra_charge_minor),
            'received' => Money::decimal($payment->amount_minor + $payment->extra_charge_minor),
            'paidDate' => $payment->paid_at->format('d M Y H:i'),
            'customer' => $invoice?->customer_snapshot ?? [],
            'merchant' => $invoice?->merchant_snapshot ?? [],
            'invoiceUrl' => $invoice !== null && Gate::allows('view', $invoice)
                ? route('core.invoices.show', $invoice)
                : null,
        ];

        return view('core::payments.show', $data);
    }

    protected function formData(Account $actor, Model $record): array
    {
        $selectedInvoiceId = old('invoice_id', request()->query('invoice_id'));
        $selectedInvoice = is_string($selectedInvoiceId) || is_int($selectedInvoiceId)
            ? Invoice::with('tenant:id,name')
                ->whereKey($selectedInvoiceId)
                ->whereIn('status', [Invoice::STATUS_ISSUED, Invoice::STATUS_PARTIALLY_PAID])
                ->whereNotNull('issued_at')
                ->whereColumn('paid_minor', '<', 'total_minor')
                ->first()
            : null;

        return [
            'idempotencyKey' => (string) Str::uuid(),
            'selectedInvoice' => $selectedInvoice,
            'selectedInvoiceId' => $selectedInvoice?->getKey(),
            'amount' => $selectedInvoice === null ? '' : Money::decimal($selectedInvoice->outstandingMinor()),
        ];
    }

    protected function redirectAfterWrite(?Model $record = null): RedirectResponse
    {
        return $record && Gate::allows('view', $record)
            ? redirect()
                ->route('core.payments.show', $record)
            : redirect()
                ->route('home');
    }
}
