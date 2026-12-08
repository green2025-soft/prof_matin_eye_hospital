<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Modules\Core\Contracts\TenantAccounts;
use Modules\Core\Http\Requests\LoginRequest;
use Modules\Core\Models\Account;
use Modules\Core\Models\Admin;
use Modules\Core\Models\Invoice;
use Modules\Core\Models\Tenant;

class SessionController extends Controller
{
    public function create(Request $request): View
    {
        $central = $request->attributes->get('application_scope') === 'central';
        $accountTypes = config('auth.login_types');
        $accountType = $request->query('account_type', 'user');

        if ($central || ! is_string($accountType) || ! array_key_exists($accountType, $accountTypes)) {
            $accountType = 'user';
        }

        $dueInvoices = collect();
        $tenant = Tenant::current();

        if (! $central && $tenant !== null) {
            $dueInvoices = Invoice::where('tenant_id', $tenant->getKey())
                ->whereNotNull('issued_at')
                ->whereNotNull('public_token')
                ->whereIn('status', [Invoice::STATUS_ISSUED, Invoice::STATUS_PARTIALLY_PAID])
                ->whereColumn('paid_minor', '<', 'total_minor')
                ->orderBy('due_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'number', 'currency', 'period_start', 'due_at', 'public_token']);
        }

        $data = [
            'loginTitle' => $central ? 'Sign in to Core administration' : 'Sign in to your workspace',
            'loginDescription' => $central ? 'Manage tenants, plans, subscriptions, invoices and payments.' : 'Manage your team, permissions, billing and workspace settings.',
            'tenantLogin' => ! $central,
            'accountType' => $accountType,
            'accountTypes' => $accountTypes,
            'dueInvoices' => $dueInvoices,
        ];
        

        return view('core::auth.login', $data);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = $request->user('web');
        $redirectUrl = $user->getAttributes()['redirect_url'] ?? null;

        if ($request->attributes->get('application_provider') === 'users' && filled($redirectUrl)) {
            $request->session()->forget('url.intended');

            return redirect()->to($redirectUrl);
        }

        if ($user->loginType() === 'doctor'
            && $user->can('prescription-dashboard.view')
            && Route::has('prescription.dashboard')) {
            $request->session()->forget('url.intended');

            return redirect()->route('prescription.dashboard');
        }

        if ($user->loginType() === 'doctor'
            && $user->can('prescriptions.view')
            && Route::has('prescription.prescriptions.index')) {
            $request->session()->forget('url.intended');

            return redirect()->route('prescription.prescriptions.index');
        }

        return redirect()->intended(route('home'));
    }

    public function enterTenant(Request $request, #[\SensitiveParameter] string $token, TenantAccounts $accounts): RedirectResponse
    {
        $tenant = Tenant::current();
        abort_unless($tenant !== null && preg_match('/\A[A-Za-z0-9]{64}\z/', $token), 403);
        $key = 'tenant-entry:'.hash('sha256', $token);
        $cache = Cache::store('tenant-handoff');

        $cache->lock($key.':lock', 10)
            ->block(3, function () use ($request, $tenant, $key, $cache): void {
                $handoff = $cache->pull($key);
                abort_unless(
                    is_array($handoff)
                        && ($handoff['tenant_id'] ?? null) === $tenant->getKey()
                        && ($handoff['domain'] ?? null) === $request->getHost()
                        && ($handoff['expires_at'] ?? 0) > now()->getTimestamp(),
                    403,
                );

                try {
                    Tenant::forgetCurrent();
                    $admin = Admin::findOrFail($handoff['admin_id']);
                    $admin->withAccessLock(function (Account $actor) use ($handoff, $request): void {
                        $current = Tenant::whereKey($handoff['tenant_id'])->lockForUpdate()->firstOrFail();
                        // Signed handoff restores a central actor independently of this tenant request.
                        abort_unless(
                            $current->status === Tenant::STATUS_ACTIVE
                                && ($actor->isOwner() || $actor->can('tenants.enter')),
                            403,
                        );
                        abort_unless(
                            $current->domains()->where('domain', $request->getHost())->exists(),
                            403,
                        );
                    });
                } finally {
                    $tenant->makeCurrent();
                }
            });

        $owner = $accounts->ownerForLogin();
        $guard = Auth::guard('web');
        $guard->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('application_scope', $request->attributes->get('application_scope'));
        $request->session()->put('ensure_valid_tenant_session_tenant_id', $tenant->getKey());
        $guard->login($owner, false);

        return redirect()->route('home')
            ->with('status', 'Tenant workspace opened.')
            ->withHeaders([
                'Cache-Control' => 'no-store',
                'Referrer-Policy' => 'no-referrer',
            ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('auth.login');
    }
}
