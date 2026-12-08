<?php

namespace Modules\Core\Enums;

enum PlatformPermission: string
{
    case ViewTenants = 'tenants.view';
    case CreateTenants = 'tenants.create';
    case UpdateTenants = 'tenants.update';
    case DeleteTenants = 'tenants.delete';
    case EnterTenants = 'tenants.enter';
    case ViewPlans = 'plans.view';
    case CreatePlans = 'plans.create';
    case UpdatePlans = 'plans.update';
    case DeletePlans = 'plans.delete';
    case ViewSubscriptions = 'subscriptions.view';
    case CreateSubscriptions = 'subscriptions.create';
    case UpdateSubscriptions = 'subscriptions.update';
    case ViewInvoices = 'invoices.view';
    case CreateInvoices = 'invoices.create';
    case UpdateInvoices = 'invoices.update';
    case DeleteInvoices = 'invoices.delete';
    case IssueInvoices = 'invoices.issue';
    case ViewPayments = 'payments.view';
    case CreatePayments = 'payments.create';
    case ViewSmsAccounts = 'sms-accounts.view';
    case CreateSmsAccounts = 'sms-accounts.create';
    case UpdateSmsAccounts = 'sms-accounts.update';
    case ViewSmsRecharges = 'sms-recharges.view';
    case UpdateSmsRecharges = 'sms-recharges.update';
    case ViewSmsHistory = 'sms-history.view';
    case UpdateSmsHistory = 'sms-history.update';
}
