@extends('core::layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="app-public-invoice">
        {{-- @include('core::partials.heading', ['title' => $pageTitle, 'description' => 'Invoice and payment details']) --}}

        <div class="row g-3">
            <div class="col-lg-7">
                <section class="app-card p-3 p-md-4" aria-labelledby="public-invoice-heading">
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
                        <span class="app-tag">{{ $statusLabel }}</span>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-sm-6">
                        <h3 class="small text-uppercase">Bill To</h3>
                        <p class="fw-semibold mb-1">{{ $customer['name'] }}</p>
                        <p class="fw-semibold mb-0">{{ $invoice?->tenant?->address??'' }}</p>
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
                            @foreach ($invoice->items as $item)
                                <tr>
                                    <td>{{ $item->description }}</td>
                                    <td class="text-end">{{ $item->quantity }}</td>
                                    <td class="text-end text-nowrap">{{ $invoice->currency }} {{ moneyDecimal($item->unit_amount_minor) }}</td>
                                    <td class="text-end text-nowrap">{{ $invoice->currency }} {{ moneyDecimal($item->line_total_minor) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            {{-- <tr><th colspan="3" class="text-end">Subtotal</th><td class="text-end text-nowrap">{{ $invoice->currency }} {{ $subtotal }}</td></tr> --}}
                            <tr><th colspan="3" class="text-end">Total</th><td class="text-end text-nowrap">{{ $invoice->currency }} {{ $total }}</td></tr>
                            <tr><th colspan="3" class="text-end">Paid</th><td class="text-end text-nowrap">{{ $invoice->currency }} {{ $paid }}</td></tr>
                            <tr><th colspan="3" class="text-end">Due</th><td class="text-end text-nowrap fw-semibold">{{ $invoice->currency }} {{ $balance }}</td></tr>
                        </tfoot>
                        </table>
                    </div>
                </section>
            </div>

            <div class="col-lg-5">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif

            @if ($checkout['canPay'])
                <section class="app-card p-3 p-md-4" aria-labelledby="public-payment-heading">
                    <h2 class="h5" id="public-payment-heading">Pay Invoice</h2>
                    <p class="text-body-secondary">Outstanding Balance: <strong>{{ $invoice->currency }} {{ $balance }}</strong></p>

                    @if ($checkout['activeAttempt'] && $checkout['activeAttempt']['provider'] === 'manual')
                        <p class="mb-2">{{ $checkout['activeAttempt']['message'] }}</p>
                        <p class="small">Extra charge: {{ $invoice->currency }} {{ $checkout['activeAttempt']['extraCharge'] }}
                            · Total payment: <strong>{{ $invoice->currency }} {{ $checkout['activeAttempt']['total'] }}</strong></p>
                    @else
                        @if ($checkout['activeAttempt'])
                            <p class="mb-2">{{ $checkout['activeAttempt']['message'] }}</p>
                            <p class="small">Extra charge: {{ $invoice->currency }} {{ $checkout['activeAttempt']['extraCharge'] }}
                                · Total payment: <strong>{{ $invoice->currency }} {{ $checkout['activeAttempt']['total'] }}</strong></p>
                        @endif
                        @if ($checkout['activeAttempt'] && $checkout['activeAttempt']['canCheck'])
                            <p class="form-text mb-0">You can start another gateway payment now. Successful gateway payments are recorded automatically.</p>
                            <form class="d-none" action="{{ route('core.public-invoices.checkout-status', [$token, $checkout['activeAttempt']['id']]) }}"
                                method="POST" data-checkout-auto-status data-attempt-id="{{ $checkout['activeAttempt']['id'] }}" aria-hidden="true">
                                @csrf
                            </form>
                        @endif
                        @if ($checkout['providers'] !== [])
                            <form action="{{ $checkout['checkoutAction'] }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="public-payment-amount">Amount to Pay</label>
                                <input class="{{ inputClass('amount') }}" id="public-payment-amount" name="amount" type="text"
                                    inputmode="decimal" value="{{ getValue('amount', null, $balance) }}" required
                                    data-payment-amount data-payment-balance="{{ $balance }}" {{ inputAttrs('amount', 'public-payment-amount') }}>
                                @error('amount')<div class="invalid-feedback d-block" id="amount-error">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="public-payment-provider">Payment Method</label>
                                <select class="{{ inputClass('provider', 'form-select') }}" id="public-payment-provider"
                                    name="provider" required data-payment-provider {{ inputAttrs('provider') }}>
                                    @foreach ($checkout['providers'] as $value => $method)
                                        <option value="{{ $value }}" data-extra-charge-percent="{{ $method['extraChargePercent'] }}"
                                            {{ getSelected($value, 'provider', null, $checkout['defaultProvider']) }}>
                                            {{ $method['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('provider')<div class="invalid-feedback d-block" id="provider-error">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3" data-manual-payment-fields>
                                @include('core::invoices.manual-payment-details', ['checkout' => $checkout])
                            </div>
                            <p class="small mb-1">Payment Gateway Fees: {{ $invoice->currency }} <span data-payment-extra-charge>{{ $checkout['providers'][$checkout['defaultProvider']]['extraCharge'] }}</span></p>
                            <p class="fw-semibold">Total Payment: {{ $invoice->currency }} <span data-payment-total>{{ $checkout['providers'][$checkout['defaultProvider']]['total'] }}</span></p>
                            <button class="btn btn-primary" type="submit">Payment</button>
                            </form>
                        @else
                            <p class="mb-0 text-body-secondary">No payment methods are currently available.</p>
                        @endif
                    @endif
                </section>
            @else
                <section class="app-card p-3 p-md-4" aria-live="polite">
                    <h2 class="h5">{{ $invoice->status === \Modules\Core\Models\Invoice::STATUS_PAID ? 'Payment Complete' : 'Invoice Balance' }}</h2>
                    <p class="mb-0">{{ $invoice->status === \Modules\Core\Models\Invoice::STATUS_PAID ? 'This invoice is fully paid. Online payment is disabled.' : 'There is no outstanding amount to pay.' }}</p>
                </section>
            @endif
            </div>
        </div>
    </div>
@endsection
