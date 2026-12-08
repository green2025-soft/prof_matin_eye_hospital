@extends('core::layouts.app')

@section('title', $pageTitle)

@section('content')
    @include('core::partials.heading', [
        'title' => $pageTitle,
        'create' => [
            'model' => resourceModel('core.invoices.create'),
            'url' => route('core.invoices.create'),
            'label' => 'New Invoice',
        ],
    ])

    @can('create', resourceModel('core.invoices.create'))
        <div class="d-flex justify-content-end mb-3">
            <form action="{{ route('core.invoices.generate') }}" method="POST">
                @csrf
                <button class="btn btn-outline-primary" type="submit"><i class="fa-solid fa-file-invoice me-2" aria-hidden="true"></i>Generate</button>
            </form>
        </div>
    @endcan

    @foreach ($summaries as $summary)
    <section class="app-card p-3 p-md-3 mb-2" aria-label="{{ $summary->currency }} invoice summary">
        <div class="d-flex justify-content-between align-items-center gap-3">
            <h2 class="h6 mb-0">{{ $summary->currency }} summary</h2>
            <span class="small text-body-secondary">{{ $summary->invoice_count }} issued invoices</span>
        </div>
        <div class="row g-3">
            <div class="col-sm-4">
                <div class="small text-body-secondary mb-1">Invoiced</div>
                <div class="h5 mb-0">{{ $summary->currency }} {{ moneyDecimal($summary->total) }}</div>
            </div>
            <div class="col-sm-4">
                <div class="small text-body-secondary mb-1">Paid</div>
                <div class="h5 mb-0">{{ $summary->currency }} {{ moneyDecimal($summary->paid) }}</div>
            </div>
            <div class="col-sm-4">
                <div class="small text-body-secondary mb-1">Outstanding</div>
                <div class="h5 mb-0">{{ $summary->currency }} {{ moneyDecimal($summary->balance) }}</div>
            </div>
        </div>
    </section>
    @endforeach

    <section class="app-card overflow-hidden">
        <form class="p-3 border-bottom" action="{{ route('core.invoices.index') }}" method="GET">
            <div class="row g-3 align-items-end">
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="search">Invoice number</label>
                    <input class="{{ inputClass('search') }}" id="search" name="search" type="search"
                        value="{{ getValue('search', null, $filters['search'] ?? '') }}" placeholder="Number starts with..."
                        {{ inputAttrs('search') }}>
                    @error('search')
                        <div class="invalid-feedback d-block" id="search-error">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="filter_tenant_id">Workspace</label>
                    <select class="{{ inputClass('filter_tenant_id', 'form-select') }}" id="filter_tenant_id" name="filter_tenant_id"
                        data-ajax-select data-url="{{ route('core.invoices.workspace-options') }}"
                        data-label-field="text" data-placeholder="All workspaces" {{ inputAttrs('filter_tenant_id') }}>
                        <option value=""></option>
                        @if ($selectedWorkspace !== null)
                            <option value="{{ $selectedWorkspace->id }}" selected>{{ $selectedWorkspace->name }}</option>
                        @endif
                    </select>
                    @error('filter_tenant_id')
                        <div class="invalid-feedback d-block" id="filter_tenant_id-error">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6 col-xl-2">
                    <label class="form-label" for="status">Status</label>
                    <select class="{{ inputClass('status', 'form-select') }}" id="status" name="status" {{ inputAttrs('status') }}>
                        <option value="">All statuses</option>
                        @foreach ($filterOptions['status'] as $value => $label)
                            <option value="{{ $value }}" {{ getSelected($value, 'status', null, $filters['status'] ?? '') }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')
                        <div class="invalid-feedback d-block" id="status-error">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6 col-xl-2">
                    @include('core::partials.filter-actions', ['routePrefix' => 'core.invoices'])
                </div>
            </div>
        </form>

        @if ($records->isEmpty())
            @include('core::partials.empty', [
                'title' => 'No invoices found',
                'description' => 'Create a draft invoice or change the filters.',
                'icon' => 'file-invoice',
            ])
        @else
            @include('core::invoices.table', [
                'records' => $records,
                'statusOptions' => $filterOptions['status'],
                'invoiceRoutePrefix' => 'core.invoices',
                'showWorkspace' => true,
                'canRecordPayment' => $canReviewPayments,
            ])
        @endif

        @if ($canReviewPayments)
            @include('core::invoices.payment-modal', ['idempotencyKey' => $paymentIdempotencyKey])
        @endif

        @include('core::partials.pagination', ['paginator' => $records, 'filters' => $filters])
    </section>
    @include('core::invoices.manual-submissions')
@endsection
