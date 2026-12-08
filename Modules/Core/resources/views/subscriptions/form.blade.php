@extends('core::layouts.app')

@section('title', $pageTitle)

@section('content')
    @include('core::partials.heading', ['title' => $pageTitle, 'description' => 'Assign a plan and control renewal. Paid access starts after invoice settlement.'])

    @if (! $hasEligibleTenants)
        <section class="app-card p-3 p-md-4">
            <h2 class="h5">New workspaces already have a subscription</h2>
            <p class="text-body-secondary">
                The Starter subscription is assigned automatically during setup. To choose another plan, update the existing subscription.
            </p>
            @if ($existingSubscriptions->isNotEmpty())
                <div class="list-group mb-3">
                    @foreach ($existingSubscriptions as $existingSubscription)
                        <div class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div class="text-break">
                                <div class="fw-semibold">{{ $existingSubscription->tenant->name }}</div>
                                <div class="small text-body-secondary">
                                    {{ $existingSubscription->plan->name }} · {{ $statuses[$existingSubscription->status] }}
                                </div>
                            </div>
                            @can('update', $existingSubscription)
                                <a class="btn btn-outline-primary btn-sm"
                                    href="{{ route('core.subscriptions.edit', $existingSubscription) }}">Change plan</a>
                            @endcan
                        </div>
                    @endforeach
                </div>
            @endif
            @if ($subscriptionsUrl)
                <a class="btn btn-primary" href="{{ $subscriptionsUrl }}">Manage existing subscriptions</a>
            @endif
        </section>
    @elseif (! $hasPlans)
        <section class="app-card p-3 p-md-4">
            <h2 class="h5">An active plan is required</h2>
            <p class="text-body-secondary">Create or activate a plan before assigning a subscription.</p>
            @if ($createPlanUrl)
                <a class="btn btn-primary" href="{{ $createPlanUrl }}">Create a plan</a>
            @endif
        </section>
    @else
        <form class="app-card p-3 p-md-4" action="{{ $formAction }}" method="POST">
            @csrf
            @if ($formMethod !== 'POST') @method($formMethod) @endif
            <section class="app-form-section" aria-labelledby="subscription-details-heading">
                <h2 class="app-form-section-title" id="subscription-details-heading">Subscription details</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="tenant_id">Tenant <span class="text-danger" aria-hidden="true">*</span></label>
                        @if ($subscription->exists)
                            <input class="form-control" id="tenant_id" type="text" value="{{ $subscription->tenant->name }}" readonly>
                        @else
                            <input class="{{ inputClass('tenant_id') }}" id="tenant_id" name="tenant_id" type="number" value="{{ getValue('tenant_id') }}" list="subscription-tenants" min="1" step="1" required {{ inputAttrs('tenant_id', null, 'tenant-help') }}>
                            <datalist id="subscription-tenants">@foreach ($tenants as $tenant)<option value="{{ $tenant->id }}">{{ $tenant->name }}</option>@endforeach</datalist>
                            <p class="form-text" id="tenant-help">Choose a workspace or enter its numeric tenant ID.</p>
                            @error('tenant_id')<div class="invalid-feedback d-block" id="tenant_id-error">{{ $message }}</div>@enderror
                        @endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="plan_id">Plan <span class="text-danger" aria-hidden="true">*</span></label>
                        <select class="{{ inputClass('plan_id', 'form-select') }}" id="plan_id" name="plan_id" required {{ inputAttrs('plan_id', null, 'plan-help') }}>
                            <option value="">Select a plan</option>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" {{ old('plan_id', $subscription->plan_id ?? '') == $plan->id ? 'selected' : '' }}>
                                    {{ $plan->name }}
                                </option>
                            @endforeach
                        </select>
                        <p class="form-text" id="plan-help">
                            Change plans after the current paid period ends; new paid access starts after invoice settlement.
                        </p>
                        @error('plan_id')<div class="invalid-feedback d-block" id="plan_id-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-4">
                        <label class="form-label" for="starts_at">Subscription Start Date <span class="text-danger" aria-hidden="true">*</span></label>
                        <div class="input-group" data-datepicker>
                            <input class="{{ inputClass('starts_at') }}" id="starts_at" name="starts_at" type="text"
                                value="{{ getValue('starts_at', null, $subscription->starts_at?->format('Y-m-d') ?? $defaultStartDate) }}"
                                placeholder="YYYY-MM-DD" autocomplete="off" required data-input
                                {{ inputAttrs('starts_at', null, 'starts-at-help') }}>
                            <button class="btn btn-outline-secondary" type="button" data-toggle aria-label="Choose start date">
                                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                            </button>
                        </div>
                        <p class="form-text mb-0" id="starts-at-help">
                            @if ($subscription->exists)
                                Changing this date recalculates the current period only when neither the current nor selected period has an invoice.
                                Future renewals follow this date. Use today or an earlier date.
                            @else
                                Monthly billing uses this day; months without that day use their final day.
                            @endif
                        </p>
                        @error('starts_at')<div class="invalid-feedback d-block" id="starts_at-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="invoice_generation_days_before">Generate Renewal Invoice Ahead (Day)</label>
                        <input class="{{ inputClass('invoice_generation_days_before') }}"
                            id="invoice_generation_days_before" name="invoice_generation_days_before"
                            type="number" min="0" max="{{ \Modules\Core\Models\Subscription::MAX_INVOICE_GENERATION_DAYS }}"
                            step="1" placeholder="Use central default"
                            value="{{ getValue('invoice_generation_days_before', null, $subscription->invoice_generation_days_before ?? '') }}"
                            {{ inputAttrs('invoice_generation_days_before', 'invoice_generation_days_before', 'invoice-generation-days-help') }}>
                        <p class="form-text" id="invoice-generation-days-help">
                            Blank uses the central default ({{ $globalLeadDays }} days). Enter 0 to generate on the renewal date,
                            or 1–{{ \Modules\Core\Models\Subscription::MAX_INVOICE_GENERATION_DAYS }} to generate that many days early.
                            This setting changes invoice timing, not the billing-period length.
                        </p>
                        @error('invoice_generation_days_before')<div class="invalid-feedback d-block" id="invoice_generation_days_before-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-4">
                        <label class="form-label" for="renewal">Renewal <span class="text-danger" aria-hidden="true">*</span></label>
                        <select class="{{ inputClass('renewal', 'form-select') }}" id="renewal" name="renewal" required {{ inputAttrs('renewal', null, 'renewal-help') }}>
                            <option value="renew" {{ getSelected('renew', 'renewal', null, $renewal) }}>Renew Automatically</option>
                            @if ($subscription->exists)
                                <option value="period_end" {{ getSelected('period_end', 'renewal', null, $renewal) }}>Cancel at the end of the current period</option>
                                <option value="now" {{ getSelected('now', 'renewal', null, $renewal) }}>Cancel access now</option>
                            @endif
                        </select>
                        <p class="form-text" id="renewal-help">Free plans renew without payment. Paid renewals create an invoice; payment is never charged automatically.</p>
                        @error('renewal')<div class="invalid-feedback d-block" id="renewal-error">{{ $message }}</div>@enderror
                    </div>
                </div>
            </section>
            @if ($subscription->exists)
                <section class="app-form-section" aria-labelledby="subscription-period-heading">
                    <h2 class="app-form-section-title" id="subscription-period-heading">Current billing period</h2>
                    <dl class="row small mb-0">
                        <dt class="col-sm-4">Status</dt><dd class="col-sm-8">{{ $statuses[$subscription->status] }}</dd>
                        <dt class="col-sm-4">Price</dt><dd class="col-sm-8">{{ $subscription->currency }} {{ $subscription->price }} / {{ \Modules\Core\Models\Plan::INTERVALS[$subscription->billing_interval] }}</dd>
                        <dt class="col-sm-4">Started</dt><dd class="col-sm-8">{{ $subscription->starts_at?->format('d M Y H:i') ?? '—' }}</dd>
                        <dt class="col-sm-4">Period</dt><dd class="col-sm-8">{{ $subscription->current_period_starts_at?->format('d M Y') ?? '—' }} — {{ $subscription->current_period_ends_at?->format('d M Y') ?? '—' }}</dd>
                        <dt class="col-sm-4">Trial ends</dt><dd class="col-sm-8">{{ $subscription->trial_ends_at?->format('d M Y H:i') ?? '—' }}</dd>
                    </dl>
                </section>
            @endif
            @include('core::partials.form-actions', ['model' => $subscription, 'routePrefix' => $routePrefix, 'submitLabel' => $submitLabel])
        </form>
    @endif
@endsection
