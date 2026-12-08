<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Core\Helpers\Money;
use Modules\Core\Http\Requests\InvoiceActionRequest;
use Modules\Core\Http\Requests\InvoiceDueDateRequest;
use Modules\Core\Http\Requests\InvoiceRequest;
use Modules\Core\Http\Requests\ListRequest;
use Modules\Core\Http\Requests\SelectorRequest;
use Modules\Core\Jobs\GenerateDueInvoices;
use Modules\Core\Models\Invoice;
use Modules\Core\Models\Tenant;
use Modules\Core\Services\InvoiceService;

class InvoiceController extends BaseController
{
    protected string $model = Invoice::class;

    protected string $title = 'Invoice';

    protected string $service = InvoiceService::class;

    protected string $views = 'core::invoices';

    protected string $parameter = 'invoice';

    public function index(ListRequest $request, InvoiceService $invoices): View
    {
        $data = $invoices->indexData($request->user('web'), $request->validated());

        return $this->listData($request, $data);
    }

    public function generate(): RedirectResponse
    {
        Gate::authorize('create', Invoice::class);
        $result     = GenerateDueInvoices::dispatchSync(failOnError: false);
        $response   = Gate::allows('viewAny', Invoice::class) ? redirect()->route('core.invoices.index') : redirect()->route('home');
        $response->with('status', 'Generated '.$result['generated'].' invoices; processed '.$result['processed'].' due subscriptions.');

        if ($result['failed'] !== []) {
            $response->with('warning', 'Some subscriptions failed: '.implode(', ', $result['failed']).'. Review the application log, fix the cause, and generate again.');
        }

        return $response;
    }

    public function store(InvoiceRequest $request): RedirectResponse
    {
        return $this->saveData($request);
    }

    public function tenantOptions(SelectorRequest $request): JsonResponse
    {
        $filters    = $request->validated();
        $query      = Tenant::with('subscription.plan')->select(['id', 'name']);
        $search     = trim($filters['search'] ?? '');

        if ($search !== '') {
            $query->whereLike('name', addcslashes($search, '\\%_').'%');
        }

        $tenants = $query->orderBy('name')->orderBy('id')->simplePaginate(20, ['id', 'name'], 'page', $filters['page'] ?? 1);

        $results = $tenants->getCollection()->map(function (Tenant $tenant): array {
                $subscription   = $tenant->subscription;
                $planName       = $subscription?->plan?->name;

                return [
                    'id'            => $tenant->getKey(),
                    'text'          => $tenant->name.($planName ? ' — '.$planName : ''),
                    'planAvailable' => $subscription === null ? '0' : '1',
                    'planName'      => $planName ?? '',
                    'planDescription' => $subscription === null ? '' : 'Plan: '.($planName ?? 'Subscription').' — '.$subscription->billing_interval.' subscription',
                    'planPrice'     => $subscription === null ? '' : Money::decimal($subscription->price_minor),
                    'planCurrency'  => $subscription?->currency ?? '',
                    'planInterval'  => $subscription?->billing_interval ?? '',
                ];
            });

        return response()->json([
            'results'       => $results,
            'pagination'    => ['more' => $tenants->hasMorePages()],
        ]);
    }

    public function workspaceOptions(SelectorRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $search = trim($filters['search'] ?? '');
        $query = Tenant::query()
            ->select(['id', 'name']);

        if ($search !== '') {
            $query->whereLike('name', addcslashes($search, '\\%_').'%');
        }

        $workspaces = $query
            ->orderBy('name')
            ->orderBy('id')
            ->simplePaginate(20, ['id', 'name'], 'page', $filters['page'] ?? 1);

        return response()->json([
            'results' => $workspaces->getCollection()->map(fn (Tenant $tenant): array => [
                'id' => $tenant->getKey(),
                'text' => $tenant->name,
            ]),
            'pagination' => ['more' => $workspaces->hasMorePages()],
        ]);
    }

    public function show(Request $request, Invoice $invoice, InvoiceService $invoices): View
    {
        $data = $invoices->showData($request->user('web'), $invoice);
        $data['customer']['address'] = $invoice?->tenant?->address??'';

        
        return view('core::invoices.show', $data);
    }

    public function issue(InvoiceActionRequest $request, InvoiceService $invoices): RedirectResponse
    {
        $invoice = $invoices->issue($request->user('web'), $this->record($request));

        return redirect()->route('core.invoices.show', $invoice)->with('status', 'Invoice issued.');
    }

    public function updateDueDate(InvoiceDueDateRequest $request, InvoiceService $invoices): RedirectResponse
    {
        $record = $request->record();
        abort_unless($record instanceof Invoice, 404);
        $invoice = $invoices->changeDueDate($request->user('web'), $record, $request->validated('due_at'));

        return redirect()->route('core.invoices.show', $invoice)->with('status', 'Invoice due date updated.');
    }

    protected function redirectAfterWrite(?Model $record = null): RedirectResponse
    {
        if (request()->routeIs('core.invoices.destroy')) {
            return parent::redirectAfterWrite();
        }

        if ($record?->exists && Gate::allows('view', $record)) {
            return redirect()->route('core.invoices.show', $record);
        }

        return Gate::allows('viewAny', Invoice::class) ? redirect()->route('core.invoices.index'): redirect()->route('home');
    }
}
