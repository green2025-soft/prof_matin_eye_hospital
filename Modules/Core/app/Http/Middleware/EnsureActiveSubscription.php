<?php

namespace Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Core\Models\Subscription;
use Modules\Core\Models\Tenant;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Tenant::current();

        if ($tenant === null) {
            return $next($request);
        }

        $subscription = $request->attributes->has('application_subscription')
            ? $request->attributes->get('application_subscription')
            : Subscription::forTenant($tenant);
        $request->attributes->set('application_subscription', $subscription);

        if (! $subscription?->isUsable()) {
            $message = 'Workspace access is paused because a subscription payment is required. Review Billing to pay the outstanding invoice.';

            $invoice = $subscription?->outstandingInvoice();

            if ($invoice !== null) {
                $dueAt = $invoice->due_at?->format('d M Y');

                if ($dueAt === null) {
                    $message = 'A subscription payment is required to continue. Pay the outstanding invoice to restore workspace access.';
                } elseif ($invoice->due_at->isBefore(today())) {
                    $message = "The subscription invoice was due on {$dueAt}. Pay it to restore workspace access.";
                } else {
                    $message = "A subscription payment is required by {$dueAt}. Pay the invoice to continue.";
                }
            }

            abort_if($request->expectsJson(), 403, $message);

            $destination = $invoice === null
                ? redirect()->route('tenantcore.billing.index')
                : redirect()->route('tenantcore.billing.show', $invoice);

            return $destination->with('warning', $message);
        }

        return $next($request);
    }
}
