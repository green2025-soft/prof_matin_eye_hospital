<?php

use Illuminate\Support\Facades\Route;
use Modules\Core\Http\Controllers\AccountController;
use Modules\Core\Http\Controllers\CheckoutController;
use Modules\Core\Http\Controllers\DeploymentController;
use Modules\Core\Http\Controllers\GatewayController;
use Modules\Core\Http\Controllers\InvoiceController;
use Modules\Core\Http\Controllers\PaymentController;
use Modules\Core\Http\Controllers\PermissionController;
use Modules\Core\Http\Controllers\PlanController;
use Modules\Core\Http\Controllers\PlanPermissionController;
use Modules\Core\Http\Controllers\PublicInvoiceController;
use Modules\Core\Http\Controllers\RoleController;
use Modules\Core\Http\Controllers\SettingController;
use Modules\Core\Http\Controllers\SmsAccountController;
use Modules\Core\Http\Controllers\SmsMessageController;
use Modules\Core\Http\Controllers\SmsRechargeController;
use Modules\Core\Http\Controllers\SubscriptionController;
use Modules\Core\Http\Controllers\TenantController;

Route::middleware(['web', 'auth', 'core.permission'])->prefix('core')->name('core.')->group(function (): void {
    Route::middleware('central')->group(function (): void {
        Route::middleware(['can:deploy-server', 'throttle:600,1'])
            ->controller(DeploymentController::class)->prefix('deploy')->name('deploy.')->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::post('run', 'run')->name('run');
            });

        Route::post('tenants/{tenant}/enter', [TenantController::class, 'enter'])->middleware('throttle:10,1')->name('tenants.enter');
        Route::resource('tenants', TenantController::class)->except('show');
        Route::resource('admins', AccountController::class)->parameters(['admins' => 'account'])->names('accounts')->except('show');
        Route::resource('plans', PlanController::class)->except('show');
        Route::resource('plan-permissions', PlanPermissionController::class)->parameters(['plan-permissions' => 'plan'])->only(['index', 'update']);
        Route::resource('subscriptions', SubscriptionController::class)->except(['show', 'destroy']);
        Route::controller(InvoiceController::class)->prefix('invoices')->name('invoices.')->group(function (): void {
            Route::post('generate', 'generate')->name('generate');
            Route::get('tenant-options', 'tenantOptions')->name('tenant-options');
            Route::get('workspace-options', 'workspaceOptions')->name('workspace-options');
            Route::patch('{invoice}/due-date', 'updateDueDate')->name('due-date');
            Route::post('{invoice}/issue', 'issue')->name('issue');
        });
        Route::resource('invoices', InvoiceController::class)->except('show');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('payments/invoice-options', [PaymentController::class, 'invoiceOptions'])->name('payments.invoice-options');
        Route::resource('payments', PaymentController::class)->only(['index', 'create', 'store', 'show']);
        Route::resource('settings', SettingController::class)->only(['index', 'edit', 'update']);
        Route::resource('sms-accounts', SmsAccountController::class)->parameters(['sms-accounts' => 'sms_account'])->only(['index', 'create', 'store', 'edit', 'update']);
        Route::get('sms-recharges/{sms_recharge}/proof', [SmsRechargeController::class, 'proof'])->name('sms-recharges.proof');
        Route::resource('sms-recharges', SmsRechargeController::class)->parameters(['sms-recharges' => 'sms_recharge'])->only(['index', 'show', 'update']);
        Route::post('sms-history/{sms_message}/resolve', [SmsMessageController::class, 'resolve'])->name('sms-history.resolve');
        Route::resource('sms-history', SmsMessageController::class)->parameters(['sms-history' => 'sms_message'])->only(['index', 'show']);
        Route::controller(CheckoutController::class)->prefix('checkouts/{checkout}')->name('checkouts.')->group(function (): void {
            Route::post('approve', 'approve')->name('approve');
            Route::post('reject', 'reject')->name('reject');
            Route::get('proof', 'proof')->name('proof');
        });
    });

    Route::middleware('subscribed')->group(function (): void {
        Route::resource('roles', RoleController::class)->except('show');
        Route::resource('permissions', PermissionController::class)->parameters(['permissions' => 'role'])->only(['index', 'update']);
    });
});

Route::middleware(['web', 'throttle:gateway-callback'])->prefix('core/payments')->name('gateway.')
    ->controller(GatewayController::class)->group(function (): void {
        Route::match(['get', 'post'], 'callback/{gateway}/{token}', 'callback')->name('callback');
        Route::post('notify/{gateway}/{token}', 'notify')->name('notify');
    });

Route::middleware('web')->group(function (): void {
    Route::get('/invoice/view/{token}', [PublicInvoiceController::class, 'show'])->where('token', '[a-f0-9]{64}')->name('core.public-invoices.show');
    Route::post('/invoice/view/{token}/checkout', [PublicInvoiceController::class, 'checkout'])->where('token', '[a-f0-9]{64}') ->middleware('throttle:10,1')->name('core.public-invoices.checkout');
    Route::post('/invoice/view/{token}/checkout/{checkout}/status', [PublicInvoiceController::class, 'reconcile'])
        ->where('token', '[a-f0-9]{64}')
        ->whereNumber('checkout')
        ->middleware('throttle:10,1')
        ->name('core.public-invoices.checkout-status');
});
