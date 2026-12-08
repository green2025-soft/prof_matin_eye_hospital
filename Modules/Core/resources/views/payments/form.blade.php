@extends('core::layouts.app')

@section('title', $pageTitle)

@section('content')
    @include('core::partials.heading', [
        'title' => $pageTitle,
    ])

    <form class="app-card p-3 p-md-4" action="{{ $formAction }}" method="POST">
        @csrf
        <input name="idempotency_key" type="hidden" value="{{ getValue('idempotency_key', null, $idempotencyKey) }}">

        <section class="app-form-section" aria-labelledby="payment-details-heading">
            {{-- <h2 class="app-form-section-title" id="payment-details-heading">Payment Details</h2> --}}
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="invoice-id">Invoice</label>
                    <select class="{{ inputClass('invoice_id', 'form-select') }}" id="invoice-id" name="invoice_id" required
                        data-ajax-select data-url="{{ route('core.payments.invoice-options') }}"
                        data-label-field="text"
                        data-placeholder="Search invoice number, workspace, or ID"
                        {{ inputAttrs('invoice_id', 'invoice-id', 'invoice-id-help') }}>
                        <option value="">Select an Invoice</option>
                        @if ($selectedInvoice)
                            <option value="{{ $selectedInvoice->id }}" selected>
                                {{ $selectedInvoice->number ?: 'Invoice #'.$selectedInvoice->id }}
                                — {{ $selectedInvoice->tenant->name }}
                                — {{ $selectedInvoice->currency }} {{ moneyDecimal($selectedInvoice->outstandingMinor()) }} due
                            </option>
                        @endif
                    </select>
                    <div class="form-text" id="invoice-id-help">
                        Search payable invoices by invoice number, workspace, or ID. The balance shown is the amount still due.
                    </div>
                    @error('invoice_id')
                        <div class="invalid-feedback d-block" id="invoice-id-error">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="amount">Amount Received</label>
                    <input class="{{ inputClass('amount') }}" id="amount" name="amount" type="text" inputmode="decimal"
                        value="{{ getValue('amount', null, $amount) }}" placeholder="0.00" required {{ inputAttrs('amount') }}>
                    @error('amount')
                        <div class="invalid-feedback d-block" id="amount-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </section>

        <p class="small text-body-secondary">
            Payments are final once recorded. The server checks the remaining balance before saving.
        </p>
        @include('core::partials.form-actions', [
            'model' => $payment,
            'routePrefix' => 'core.payments',
            'submitLabel' => 'Save',
        ])
    </form>
@endsection
