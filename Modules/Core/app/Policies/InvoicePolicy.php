<?php

namespace Modules\Core\Policies;

use Illuminate\Database\Eloquent\Model;
use Modules\Core\Models\Account;
use Modules\Core\Models\Admin;
use Modules\Core\Models\Invoice;
use Modules\Core\Models\Tenant;

class InvoicePolicy extends PlatformPolicy
{
    protected string $permission = 'invoices';

    public function view(Account $actor, Model $record): bool
    {
        if (! $record instanceof Invoice) {
            return false;
        }
        if ($actor instanceof Admin) {
            return $record->status !== Invoice::STATUS_VOID && $this->allowed($actor, 'view');
        }

        return $record->issued_at !== null && $record->status !== Invoice::STATUS_VOID
            && Tenant::current()?->getKey() === $record->tenant_id
            && (request()->attributes->get('navigation_permissions', [])['billing.view'] ?? false);
    }

    public function update(Account $actor, Model $record): bool
    {
        return $record instanceof Invoice && $record->canBeRevised() && $this->allowed($actor, 'update');
    }

    public function updateDueDate(Account $actor, Model $record): bool
    {
        return $record instanceof Invoice && $record->isPayable()
            && $record->outstandingMinor() > 0 && $this->allowed($actor, 'update');
    }

    public function issue(Account $actor, Invoice $invoice): bool
    {
        return $invoice->isDraft() && $invoice->issued_at === null && $this->allowed($actor, 'issue');
    }

    public function delete(Account $actor, Model $record): bool
    {
        return $record instanceof Invoice && $record->canBeRevised() && $this->allowed($actor, 'delete');
    }
}
