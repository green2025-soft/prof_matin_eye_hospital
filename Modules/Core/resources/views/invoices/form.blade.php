@extends('core::layouts.app')

@section('title', $pageTitle)

@section('content')
    @php($postedItems = getValue('items', null, $items))
    @php($formItems = collect(is_iterable($postedItems) ? $postedItems : [])->take(100))

    @include('core::partials.heading', [
        'title' => $pageTitle,
        'description' => '',
    ])

    <form class="app-card p-3 p-md-4" action="{{ $formAction }}" method="POST" data-invoice-editor>
        @csrf
        @if ($formMethod !== 'POST')
            @method($formMethod)
        @endif

        <section class="app-form-section" aria-labelledby="invoice-details-heading">

            <div class="row g-3">
                <div class="col-md-6 col-xl-5">
                    <label class="form-label" for="tenant-id">Workspace</label>
                    @if ($invoice->exists)
                        <input class="form-control" id="tenant-id" type="text" value="{{ $invoice->tenant->name }}" readonly>
                    @else
                        <select class="{{ inputClass('tenant_id', 'form-select') }}" id="tenant-id" name="tenant_id" required
                            data-ajax-select data-url="{{ route('core.invoices.tenant-options') }}" data-label-field="text"
                            data-placeholder="Search for a workspace" {{ inputAttrs('tenant_id', 'tenant-id') }}>
                            <option value="">Select a workspace</option>
                            @if ($selectedTenant)
                                @php($subscription = $selectedTenant->subscription)
                                <option value="{{ $selectedTenant->id }}"
                                    data-plan-available="{{ $subscription ? '1' : '0' }}"
                                    data-plan-name="{{ $subscription?->plan?->name ?? '' }}"
                                    data-plan-description="{{ $subscription?->plan ? 'Plan: '.$subscription->plan->name.' — '.$subscription->billing_interval.' subscription' : '' }}"
                                    data-plan-price="{{ $subscription ? moneyDecimal($subscription->price_minor) : '' }}"
                                    data-plan-currency="{{ $subscription?->currency ?? '' }}"
                                    data-plan-interval="{{ $subscription?->billing_interval ?? '' }}"
                                    selected>
                                    {{ $selectedTenant->name }}{{ $subscription?->plan?->name ? ' — '.$subscription->plan->name : '' }}
                                </option>
                            @endif
                        </select>
                        <div class="form-text" id="tenant-id-help">
                            The current plan price is added as the first line. Add any additional billable items below.
                        </div>
                        @error('tenant_id')
                            <div class="invalid-feedback d-block" id="tenant-id-error">{{ $message }}</div>
                        @enderror
                    @endif
                </div>
                <div class="col-md-3 col-xl-2">
                    <label class="form-label" for="invoice-currency">Currency</label>
                    <input class="form-control" id="invoice-currency" type="text" value="{{ $currency }}"
                        data-default-currency="{{ $defaultCurrency }}" readonly>
                </div>
                <div class="col-md-3 col-xl-3">
                    <label class="form-label" for="due-at">Due Date</label>
                    <div class="input-group" data-datepicker>
                        <input class="{{ inputClass('due_at') }}" id="due-at" name="due_at" type="text" inputmode="numeric"
                            autocomplete="off" placeholder="YYYY-MM-DD"
                            value="{{ getValue('due_at', null, $invoice->due_at?->toDateString()) }}" data-input
                            {{ inputAttrs('due_at', 'due-at') }}>
                        <button class="btn btn-outline-secondary" type="button" data-toggle aria-controls="due-at" aria-label="Choose due date" title="Choose due date">
                            <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                    @error('due_at')
                        <div class="invalid-feedback d-block" id="due-at-error">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6 col-xl-2">
                    <label class="form-label" for="invoice-status">Status</label>
                    @if ($invoice->issued_at)
                        <input class="form-control" id="invoice-status" type="text" value="Unpaid" readonly>
                    @else
                        <select class="{{ inputClass('status', 'form-select') }}" id="invoice-status" name="status" required {{ inputAttrs('status', 'invoice-status') }}>
                            <option value="draft" {{ getSelected('draft', 'status', $invoice, 'draft') }}>Draft</option>
                            @can('issue', $invoice)
                                <option value="issued" {{ getSelected('issued', 'status', $invoice, 'draft') }}>Issue now</option>
                            @endcan
                        </select>
                    @endif
                    @error('status')
                        <div class="invalid-feedback d-block" id="invoice-status-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </section>

        <section class="app-form-section" aria-labelledby="invoice-items-heading">
            <h2 class="app-form-section-title" id="invoice-items-heading">Line Item</h2>
            <p class="app-form-section-note">
                Amounts are in {{ $currency }}. Quantities are whole numbers; totals are calculated when you save.
            </p>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Description</th>
                            <th scope="col">Quantity</th>
                            <th scope="col">Unit Amount</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody data-invoice-items>
                        @forelse ($formItems as $index => $item)
                            @include('core::invoices.item-row', ['index' => $index, 'item' => $item])
                        @empty
                            @include('core::invoices.item-row', ['index' => 0, 'item' => []])
                        @endforelse
                    </tbody>
                </table>
            </div>
            @error('items')
                <div class="invalid-feedback d-block mb-3">{{ $message }}</div>
            @enderror
            <button class="btn btn-outline-secondary btn-sm" type="button" data-invoice-add>
                <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>
                Add Item
            </button>
            <template data-invoice-template>
                @include('core::invoices.item-row', ['index' => '__INDEX__', 'item' => []])
            </template>
        </section>

        <section class="app-form-section">
            <label class="form-label" for="notes">Notes</label>
            <textarea class="{{ inputClass('notes') }}" id="notes" name="notes" rows="3" {{ inputAttrs('notes') }}>{{ getValue('notes', $invoice) }}</textarea>
            @error('notes')
                <div class="invalid-feedback d-block" id="notes-error">{{ $message }}</div>
            @enderror
        </section>

        @include('core::partials.form-actions', [
            'model' => $invoice,
            'routePrefix' => 'core.invoices',
            'submitLabel' => $submitLabel,
        ])
    </form>
@endsection
