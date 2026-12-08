@extends('core::layouts.app')

@php($invoiceTitle = $invoice->number ? $pageTitle : 'Invoice #'.$invoice->id)

@section('title', $invoiceTitle)

@section('content')
    <div class="app-print-hidden">
        @include('core::partials.heading', [
            'title' => $invoiceTitle,
            'description' => 'Invoice details and payment history.',
        ])
        <div class="d-flex flex-wrap gap-2 mb-4">
            <button class="btn btn-warning" type="button" data-print>
                <i class="fa-solid fa-print me-2" aria-hidden="true"></i>
                Print
            </button>
            @if ($publicInvoiceUrl)
                <a class="btn btn-outline-primary" href="{{ $publicInvoiceUrl }}" target="_blank" rel="noopener">
                    Open Public Invoice
                </a>
            @endif
            @can('update', $invoice)
                <a class="btn btn-outline-secondary" href="{{ route('core.invoices.edit', $invoice) }}">Edit Invoice</a>
            @endcan
            @can('issue', $invoice)
                <form action="{{ route('core.invoices.issue', $invoice) }}" method="POST"
                    data-confirm="Issue this invoice? Its details will become final.">
                    @csrf
                    <button class="btn btn-primary" type="submit">Issue</button>
                </form>
            @endcan
            @if ($canRecordPayment)
                <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#invoice-payment-modal"
                    data-invoice-id="{{ $invoice->getKey() }}"
                    data-invoice-label="{{ $invoice->number ?: 'Invoice #'.$invoice->getKey() }}"
                    data-invoice-workspace="{{ $invoice->tenant->name }}"
                    data-invoice-currency="{{ $invoice->currency }}"
                    data-invoice-balance="{{ $balance }}">
                    Record Payment
                </button>
            @endif
        </div>
    </div>
    <div class="row g-3">
        <div class="col-lg-7">
            <article class="app-card p-3 p-md-4 app-invoice-document" aria-labelledby="invoice-title">
                <div class="d-flex flex-wrap justify-content-between gap-4 border-bottom pb-4 mb-4">
                    <div>
                        <h2 class="h5" id="invoice-title">{{ $merchant['name'] }}</h2>
                        @if ($merchant['address'] ?? '')
                            <p class="small mb-1 text-break">{{ $merchant['address'] }}</p>
                        @endif
                        <p class="small mb-1">
                            {{ $merchant['email'] ?? '' }}
                            @if ($merchant['phone'] ?? '')
                                <span class="ms-2">{{ $merchant['phone'] }}</span>
                            @endif
                        </p>
                        @if ($merchant['tax_id'] ?? '')
                            <p class="small mb-0">Tax ID: {{ $merchant['tax_id'] }}</p>
                        @endif
                    </div>
                    <div class="text-md-end">
                        <h2 class="h4">INVOICE</h2>
                        <p class="fw-semibold mb-1">{{ $invoice->number ?: 'Invoice #'.$invoice->id }}</p>
                        <span class="app-tag invoice-status">{{ $statusLabel }}</span>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-sm-6">
                        <h3 class="small  text-uppercase">Bill To</h3>
                        <p class="fw-semibold mb-1">{{ $customer['name'] }}</p>
                        <p class="small mb-0">{{ $customer['address'] ?? '' }}</p>
                        <p class="small mb-0">{{ $customer['email'] ?? '' }}</p>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <p class="small mb-1">Issued: {{ $issuedDate ?? 'Not issued' }}</p>
                        <p class="small mb-1">Due: {{ $dueDate ?? 'Not specified' }}</p>
                        @if ($periodLabel)
                            <p class="small mb-0">Period: {{ $periodLabel }}</p>
                        @endif
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table app-table align-middle">
                        <thead>
                            <tr>
                                <th scope="col">Description</th>
                                <th class="text-end" scope="col">Quantity</th>
                                <th class="text-end" scope="col">Unit Price</th>
                                <th class="text-end" scope="col">Amount ({{ $invoice->currency }})</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                <tr>
                                    <td class="text-break">{{ $item->description }}</td>
                                    <td class="text-end">{{ $item->quantity }}</td>
                                    <td class="text-end">{{ moneyDecimal($item->unit_amount_minor) }}</td>
                                    <td class="text-end">{{ moneyDecimal($item->line_total_minor) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="row justify-content-end">
                    <div class="col-sm-6 col-lg-4">
                        <dl class="mb-0">
                            {{-- <div class="d-flex justify-content-between py-2">
                                <dt>Subtotal</dt>
                                <dd class="mb-0">{{ $subtotal }}</dd>
                            </div> --}}
                            <div class="d-flex justify-content-between py-2 border-top">
                                <dt>Total</dt>
                                <dd class="fw-semibold mb-0">{{ $invoice->currency }} {{ $total }}</dd>
                            </div>
                            <div class="d-flex justify-content-between py-2">
                                <dt>Paid</dt>
                                <dd class="mb-0">{{ $paid }}</dd>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-top">
                                <dt>Balance</dt>
                                <dd class="fw-semibold mb-0">{{ $invoice->currency }} {{ $balance }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                @if ($invoice->notes)
                    <div class="border-top mt-4 pt-3">
                        <h3 class="h6">Notes</h3>
                        <p class="small text-break mb-0">{{ $invoice->notes }}</p>
                    </div>
                @endif
                @if ($invoice->payment_instructions)
                    <div class="mt-3">
                        <h3 class="h6">Payment Instruction</h3>
                        <p class="small text-break mb-0">{{ $invoice->payment_instructions }}</p>
                    </div>
                @endif
            </article>
        </div>
        <div class="col-lg-5">

    @can('updateDueDate', $invoice)
        <form class="app-card p-3 p-md-4 mt-4 app-print-hidden" action="{{ route('core.invoices.due-date', $invoice) }}" method="POST">
            @csrf
            @method('PATCH')
            <label class="form-label" for="invoice-due-date">Change Due Date</label>
            <div class="d-flex flex-wrap gap-2">
                <div class="input-group flex-grow-1" data-datepicker>
                    <input class="{{ inputClass('due_at') }}" id="invoice-due-date" name="due_at" type="text"
                        inputmode="numeric" autocomplete="off" placeholder="YYYY-MM-DD"
                        value="{{ getValue('due_at', null, $invoice->due_at?->toDateString()) }}" data-input
                        {{ inputAttrs('due_at', 'invoice-due-date') }}>
                    <button class="btn btn-outline-secondary" type="button" data-toggle aria-controls="invoice-due-date"
                        aria-label="Choose due date" title="Choose due date">
                        <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                    </button>
                </div>
                <button class="btn btn-primary" type="submit">Update Due Date</button>
            </div>
            @error('due_at')
                <div class="invalid-feedback d-block" id="invoice-due-date-error">{{ $message }}</div>
            @enderror
        </form>
    @endcan

    @if ($checkout['canPay'])
        <section class="app-card p-3 p-md-4  app-print-hidden" aria-labelledby="payment-title">
            <h2 class="h5" id="payment-title">Pay This Invoice</h2>
            <p class="text-secondary small">Amount Due: <strong>{{ $invoice->currency }} {{ $balance }}</strong></p>

            @if ($checkout['activeAttempt'] && $checkout['activeAttempt']['provider'] === 'manual')
                <p class="mb-2">{{ $checkout['activeAttempt']['message'] }}</p>
                <p class="small">Extra Charge: {{ $invoice->currency }} {{ $checkout['activeAttempt']['extraCharge'] }} · Total Payment: <strong>{{ $invoice->currency }} {{ $checkout['activeAttempt']['total'] }}</strong></p>
                @if ($checkout['activeAttempt']['reference'])
                    <p class="small mb-0">Reference: {{ $checkout['activeAttempt']['reference'] }}</p>
                @endif
            @else
                @if ($checkout['activeAttempt'])
                    <p class="mb-2">{{ $checkout['activeAttempt']['message'] }}</p>
                    <p class="small">Extra Charge: {{ $invoice->currency }} {{ $checkout['activeAttempt']['extraCharge'] }} · Total Payment: <strong>{{ $invoice->currency }} {{ $checkout['activeAttempt']['total'] }}</strong></p>
                    @if ($checkout['activeAttempt']['canCheck'])
                        <p class="form-text mb-0">You can start another gateway payment now. Successful gateway payments are recorded automatically.</p>
                        <form class="d-none" action="{{ route('tenantcore.billing.checkouts.status', [$invoice, $checkout['activeAttempt']['id']]) }}"
                            method="POST" data-checkout-auto-status data-attempt-id="{{ $checkout['activeAttempt']['id'] }}" aria-hidden="true">
                            @csrf
                        </form>
                    @endif
                @endif
                @if ($checkout['providers'] !== [])
                <form action="{{ $checkout['checkoutAction'] }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label" for="provider">Payment method</label>
                            <select class="{{ inputClass('provider', 'form-select') }}" id="provider" name="provider" required data-payment-provider {{ inputAttrs('provider') }}>
                                @foreach ($checkout['providers'] as $value => $method)
                                    <option value="{{ $value }}" data-extra-charge-percent="{{ $method['extraChargePercent'] }}"
                                        data-extra-charge="{{ $method['extraCharge'] }}" data-total="{{ $method['total'] }}"
                                        {{ getSelected($value, 'provider', null, $checkout['defaultProvider']) }}>
                                        {{ $method['label'] }}
                                    </option>
                                @endforeach
                            </select>
                            @error('provider')
                                <div class="invalid-feedback" id="provider-error">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="payment-amount">Amount to Pay</label>
                            <input class="{{ inputClass('amount') }}" id="payment-amount" name="amount" type="text"
                                inputmode="decimal" value="{{ getValue('amount', null, $balance) }}" min="0.01"
                                max="{{ $balance }}" required data-payment-amount data-payment-balance="{{ $balance }}"
                                {{ inputAttrs('amount', 'payment-amount') }}>
                            @error('amount')
                                <div class="invalid-feedback d-block" id="amount-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12" data-manual-payment-fields>
                            @include('core::invoices.manual-payment-details', ['checkout' => $checkout])
                        </div>
                        <div class="col-12">
                            <p class="small mb-1">Payment Gateway Fees: {{ $invoice->currency }} <span data-payment-extra-charge>{{ $checkout['providers'][$checkout['defaultProvider']]['extraCharge'] }}</span></p>
                            <p class="fw-semibold">Total Payment: {{ $invoice->currency }} <span data-payment-total>{{ $checkout['providers'][$checkout['defaultProvider']]['total'] }}</span></p>
                            <button class="btn btn-primary" type="submit">Payment</button>
                        </div>
                    </div>
                </form>
                @else
                    <p class="mb-0 text-secondary">No payment methods are enabled. Contact the platform administrator.</p>
                @endif
            @endif
        </section>
    @endif

    @if ($payments->isNotEmpty())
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
                        @foreach ($payments as $payment)
                            <tr>
                                <td>{{ $payment->paid_at->format('d M Y') }}</td>
                                <td>{{ $payment->method ?: $payment->provider }}</td>
                                <td class="text-break">{{ $payment->provider_reference ?? '-' }}</td>
                                <td class="text-end">
                                    {{ $invoice->currency }} {{ moneyDecimal($payment->amount_minor + $payment->extra_charge_minor) }}
                                    <div class="small text-body-secondary">Invoice {{ moneyDecimal($payment->amount_minor) }} + extra {{ moneyDecimal($payment->extra_charge_minor) }}</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($canRecordPayment)
        @include('core::invoices.payment-modal', ['idempotencyKey' => $paymentIdempotencyKey])
    @endif
        </div>

    </div>




    @can('delete', $invoice)
        <form class="app-card p-3 p-md-4 mt-4 app-print-hidden" action="{{ route('core.invoices.destroy', $invoice) }}"
            method="POST" data-confirm="Delete this unpaid invoice and its line items?">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger" type="submit">Delete Invoice</button>
        </form>
    @endcan
@endsection
