<form class="app-card p-3 p-md-4" action="{{ $formAction }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <fieldset class="app-form-section border-0 p-0 mb-0" aria-labelledby="settings-{{ $setting->group }}-heading" @disabled(! $canUpdate)>
        <h2 class="app-form-section-title" id="settings-{{ $setting->group }}-heading"><span class="app-form-section-icon"><i class="fa-solid fa-{{ $groupIcon }}" aria-hidden="true"></i></span>{{ $groupLabel }}</h2>
        @error('data')<div class="invalid-feedback d-block mb-3">{{ $message }}</div>@enderror

        @if ($activeGroup === 'payments')
            <div class="row g-3 align-items-start mb-0">
                <div class="col-md-3">
                    <div class="form-check mb-3">
                        <input name="data[enabled]" type="hidden" value="0">
                        <input class="{{ inputClass('data.enabled', 'form-check-input') }}"
                            id="payment-{{ $setting->group }}-enabled" name="data[enabled]" type="checkbox" value="1"
                            {{ getChecked(1, 'data.enabled', null, $values['data']['enabled']) }}
                            {{ inputAttrs('data.enabled', 'payment-'.$setting->group.'-enabled') }}>
                        <label class="form-check-label" for="payment-{{ $setting->group }}-enabled">
                            Enable {{ $groupLabel }}
                        </label>
                        @error('data.enabled')
                            <div class="invalid-feedback d-block" id="payment-{{ $setting->group }}-enabled-error">{{ $message }}</div>
                        @enderror
                    </div>
                    @if ($setting->group !== 'manual')
                        <div class="form-check">
                            <input name="data[sandbox]" type="hidden" value="0">
                            <input class="{{ inputClass('data.sandbox', 'form-check-input') }}"
                                id="payment-{{ $setting->group }}-sandbox" name="data[sandbox]" type="checkbox" value="1"
                                {{ getChecked(1, 'data.sandbox', null, $values['data']['sandbox']) }}
                                {{ inputAttrs('data.sandbox', 'payment-'.$setting->group.'-sandbox') }}>
                            <label class="form-check-label" for="payment-{{ $setting->group }}-sandbox">Sandbox Mode</label>
                            @error('data.sandbox')
                                <div class="invalid-feedback d-block" id="payment-{{ $setting->group }}-sandbox-error">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="payment-{{ $setting->group }}-display-name">Payment Method Display Name</label>
                    <input class="{{ inputClass('data.display_name') }}" id="payment-{{ $setting->group }}-display-name"
                        name="data[display_name]" type="text"
                        value="{{ getValue('data.display_name', null, $values['data']['display_name'] ?? '') }}" maxlength="80"
                        {{ inputAttrs('data.display_name', 'payment-'.$setting->group.'-display-name') }}>
                    <div class="form-text">Leave Blank to Use {{ $groupLabel }}.</div>
                    @error('data.display_name')
                        <div class="invalid-feedback d-block" id="payment-{{ $setting->group }}-display-name-error">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="payment-{{ $setting->group }}-charge">Extra Charge (%)</label>
                    <input class="{{ inputClass('data.extra_charge') }}" id="payment-{{ $setting->group }}-charge"
                        name="data[extra_charge]" type="text" inputmode="decimal"
                        value="{{ getValue('data.extra_charge', null, $values['data']['extra_charge']) }}" maxlength="6"
                        placeholder="0.00" required
                        {{ inputAttrs('data.extra_charge', 'payment-'.$setting->group.'-charge', 'payment-'.$setting->group.'-charge-help') }}>
                    <div class="form-text" id="payment-{{ $setting->group }}-charge-help">
                        Percentage of each payment amount, from 0 to 100. Enter 0.00 for no extra charge.
                    </div>
                    @error('data.extra_charge')
                        <div class="invalid-feedback d-block" id="payment-{{ $setting->group }}-charge-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            @if ($credentialFields !== [])
                @error('credentials')<div class="invalid-feedback d-block mb-3">{{ $message }}</div>@enderror
                <div class="row g-3">
                    @include('core::settings.credentials', ['credentialFields' => $credentialFields])
                </div>
            @endif
        @endif

        @if ($setting->group === 'company')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="company-name">Company Name <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="{{ inputClass('data.name') }}" id="company-name" name="data[name]" type="text" value="{{ getValue('data.name', null, $values['data']['name']) }}" maxlength="255" autocomplete="organization" required {{ inputAttrs('data.name', 'company-name') }}>
                    @error('data.name')<div class="invalid-feedback d-block" id="company-name-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="company-email">Email Address</label>
                    <input class="{{ inputClass('data.email') }}" id="company-email" name="data[email]" type="email" value="{{ getValue('data.email', null, $values['data']['email']) }}" maxlength="255" autocomplete="email" {{ inputAttrs('data.email', 'company-email') }}>
                    @error('data.email')<div class="invalid-feedback d-block" id="company-email-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="company-phone">Phone</label>
                    <input class="{{ inputClass('data.phone') }}" id="company-phone" name="data[phone]" type="tel" inputmode="numeric" pattern="[0-9]{1,30}" value="{{ getValue('data.phone', null, $values['data']['phone']) }}" maxlength="30" autocomplete="tel" {{ inputAttrs('data.phone', 'company-phone') }}>
                    @error('data.phone')<div class="invalid-feedback d-block" id="company-phone-error">{{ $message }}</div>@enderror
                </div>
                @unless ($isPlatform)
                    <div class="col-md-6">
                        <label class="form-label" for="company-website">Website</label>
                        <input class="{{ inputClass('data.website') }}" id="company-website" name="data[website]" type="text" value="{{ getValue('data.website', null, $values['data']['website'] ?? '') }}" maxlength="255" placeholder="https://example.com"  {{ inputAttrs('data.website', 'company-website') }}>
                        @error('data.website')<div class="invalid-feedback d-block" id="company-website-error">{{ $message }}</div>@enderror
                    </div>
                @endunless
                {{-- <div class="col-md-6 d-none">
                    <label class="form-label" for="company-tax-id">Tax identification</label>
                    <input class="{{ inputClass('data.tax_id') }}" id="company-tax-id" name="data[tax_id]" type="text" value="{{ getValue('data.tax_id', null, $values['data']['tax_id']) }}" maxlength="100" autocomplete="off" {{ inputAttrs('data.tax_id', 'company-tax-id') }}>
                    @error('data.tax_id')<div class="invalid-feedback d-block" id="company-tax-id-error">{{ $message }}</div>@enderror
                </div> --}}
                <div class="col-md-6">
                    <label class="form-label" for="company-address">Address</label>
                    <textarea class="{{ inputClass('data.address') }}" id="company-address" name="data[address]" rows="3" maxlength="2000" autocomplete="street-address" {{ inputAttrs('data.address', 'company-address') }}>{{ getValue('data.address', null, $values['data']['address']) }}</textarea>
                    @error('data.address')<div class="invalid-feedback d-block" id="company-address-error">{{ $message }}</div>@enderror
                </div>
            </div>
        @elseif ($setting->group === 'branding')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="branding-name">Application Name <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="{{ inputClass('data.app_name') }}" id="branding-name" name="data[app_name]" type="text" value="{{ getValue('data.app_name', null, $values['data']['app_name']) }}" maxlength="120" required {{ inputAttrs('data.app_name', 'branding-name') }}>
                    @error('data.app_name')<div class="invalid-feedback d-block" id="branding-name-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="branding-tagline">Tagline</label>
                    <input class="{{ inputClass('data.tagline') }}" id="branding-tagline" name="data[tagline]" type="text" value="{{ getValue('data.tagline', null, $values['data']['tagline']) }}" maxlength="255" {{ inputAttrs('data.tagline', 'branding-tagline') }}>
                    @error('data.tagline')<div class="invalid-feedback d-block" id="branding-tagline-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="branding-logo">Logo</label>
                    @if ($logoUrl)
                        <img class="app-brand-preview img-thumbnail mb-2" src="{{ $logoUrl }}" alt="Current workspace logo" width="160" height="80">
                    @endif
                    <input class="{{ inputClass('logo') }}" id="branding-logo" name="logo" type="file"
                        accept=".png,.jpg,.jpeg,.webp,.gif,image/png,image/jpeg,image/webp,image/gif"
                        {{ inputAttrs('logo', 'branding-logo', 'branding-logo-help') }}>
                    <div class="form-text" id="branding-logo-help">
                        PNG, JPG, WebP, or GIF up to 2 MB. Leave empty to keep the current logo.
                    </div>
                    @error('logo')
                        <div class="invalid-feedback d-block" id="branding-logo-error">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="branding-favicon">Favicon</label>
                    @if ($faviconUrl)
                        <img class="app-brand-preview app-favicon-preview img-thumbnail mb-2" src="{{ $faviconUrl }}" alt="Current workspace favicon" width="48" height="48">
                    @endif
                    <input class="{{ inputClass('favicon') }}" id="branding-favicon" name="favicon" type="file"
                        accept=".png,.ico,image/png,image/x-icon,image/vnd.microsoft.icon"
                        {{ inputAttrs('favicon', 'branding-favicon', 'branding-favicon-help') }}>
                    <div class="form-text" id="branding-favicon-help">
                        PNG or ICO up to 512 KB. Leave empty to keep the current browser icon.
                    </div>
                    @error('favicon')
                        <div class="invalid-feedback d-block" id="branding-favicon-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        @elseif ($setting->group === 'billing')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="billing-currency">Currency Code <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="{{ inputClass('data.currency') }}" id="billing-currency" name="data[currency]" type="text" value="{{ getValue('data.currency', null, $values['data']['currency']) }}" minlength="3" maxlength="3" placeholder="BDT" required {{ inputAttrs('data.currency', 'billing-currency') }}>
                    @error('data.currency')<div class="invalid-feedback d-block" id="billing-currency-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="billing-prefix">Invoice Prefix <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="{{ inputClass('data.invoice_prefix') }}" id="billing-prefix" name="data[invoice_prefix]" type="text" value="{{ getValue('data.invoice_prefix', null, $values['data']['invoice_prefix']) }}" maxlength="20" required {{ inputAttrs('data.invoice_prefix', 'billing-prefix') }}>
                    @error('data.invoice_prefix')<div class="invalid-feedback d-block" id="billing-prefix-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="billing-default-payment-method">Default Payment Method</label>
                    <select class="{{ inputClass('data.default_payment_method', 'form-select') }}" id="billing-default-payment-method"
                        name="data[default_payment_method]" required {{ inputAttrs('data.default_payment_method', 'billing-default-payment-method') }}>
                        @foreach (config('settings.payment_groups') as $provider)
                            <option value="{{ $provider }}" {{ getSelected($provider, 'data.default_payment_method', null, $values['data']['default_payment_method']) }}>
                                {{ config('settings.groups.'.$provider.'.label') }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">If the selected method is disabled, Billing will use another enabled method.</div>
                    @error('data.default_payment_method')<div class="invalid-feedback d-block" id="billing-default-payment-method-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="billing-invoice-generation-days">Generate Renewal Invoice Ahead (Day)</label>
                    <input class="{{ inputClass('data.invoice_generation_days_before') }}" id="billing-invoice-generation-days"
                        name="data[invoice_generation_days_before]" type="number" min="0"
                        max="{{ \Modules\Core\Models\Subscription::MAX_INVOICE_GENERATION_DAYS }}" step="1"
                        value="{{ getValue('data.invoice_generation_days_before', null, $values['data']['invoice_generation_days_before']) }}"
                        required {{ inputAttrs('data.invoice_generation_days_before', 'billing-invoice-generation-days', 'billing-invoice-generation-days-help') }}>
                    <div class="form-text" id="billing-invoice-generation-days-help">
                        Choose 0–{{ \Modules\Core\Models\Subscription::MAX_INVOICE_GENERATION_DAYS }} days before renewal. Zero generates the invoice on the renewal date.
                    </div>
                    @error('data.invoice_generation_days_before')<div class="invalid-feedback d-block" id="billing-invoice-generation-days-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label" for="billing-instructions">Payment Instructions</label>
                    <textarea class="{{ inputClass('data.payment_instructions') }}" id="billing-instructions" name="data[payment_instructions]" rows="4" maxlength="4000" {{ inputAttrs('data.payment_instructions', 'billing-instructions') }}>{{ getValue('data.payment_instructions', null, $values['data']['payment_instructions']) }}</textarea>
                    @error('data.payment_instructions')<div class="invalid-feedback d-block" id="billing-instructions-error">{{ $message }}</div>@enderror
                </div>
            </div>
        @elseif ($setting->group === 'general')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="general-timezone">Timezone <span class="text-danger" aria-hidden="true">*</span></label>
                    <select class="{{ inputClass('data.timezone', 'form-select') }}" id="general-timezone" name="data[timezone]" required {{ inputAttrs('data.timezone', 'general-timezone') }}>
                        @foreach ($timezones as $timezone)
                            <option value="{{ $timezone }}" {{ getSelected($timezone, 'data.timezone', null, $values['data']['timezone']) }}>{{ $timezone }}</option>
                        @endforeach
                    </select>
                    @error('data.timezone')<div class="invalid-feedback d-block" id="general-timezone-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="general-locale">Locale <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="{{ inputClass('data.locale') }}" id="general-locale" name="data[locale]" type="text" value="{{ getValue('data.locale', null, $values['data']['locale']) }}" maxlength="12" placeholder="en" required {{ inputAttrs('data.locale', 'general-locale', 'locale-help') }}>
                    @error('data.locale')<div class="invalid-feedback d-block" id="general-locale-error">{{ $message }}</div>@enderror
                    <div class="form-text" id="locale-help">Language code, such as en or bn.</div>
                </div>
            </div>
            @if ($orderableModules !== [])
                <section class="border-top mt-4 pt-3" aria-labelledby="module-order-heading">
                    <h3 class="h6 mb-1" id="module-order-heading">Module Names &amp; Order</h3>
                    <p class="small text-body-secondary mb-3">Leave the name blank to use its default. Smaller ordering numbers appear first for everyone in this workspace.</p>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Default Name</th>
                                    <th scope="col">Display Name</th>
                                    <th scope="col">Ordering</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orderableModules as $module)
                                    @php
                                        $dashboard = $module->get('tenant_dashboard');
                                        $moduleKey = $module->getLowerName();
                                        $orderField = 'data.module_order.'.$moduleKey;
                                        $orderId = 'module-order-'.$moduleKey;
                                        $nameField = 'data.module_names.'.$moduleKey;
                                        $nameId = 'module-name-'.$moduleKey;
                                    @endphp
                                    @continue($dashboard === null)
                                    <tr>
                                        <th scope="row"><i class="fa-solid fa-{{ $dashboard['icon'] }} text-primary me-2" aria-hidden="true"></i>{{ $dashboard['label'] }}</th>
                                        <td>
                                            <label class="visually-hidden" for="{{ $nameId }}">Display Name for {{ $dashboard['label'] }}</label>
                                            <input class="{{ inputClass($nameField, 'form-control form-control-sm') }}"
                                                id="{{ $nameId }}" name="data[module_names][{{ $moduleKey }}]" type="text" maxlength="100"
                                                value="{{ getValue($nameField, null, $values['data']['module_names'][$moduleKey] ?? '') }}"
                                                placeholder="{{ $dashboard['label'] }}" {{ inputAttrs($nameField, $nameId) }}>
                                            @error($nameField)<div class="invalid-feedback d-block" id="{{ $nameId }}-error">{{ $message }}</div>@enderror
                                        </td>
                                        <td>
                                            <label class="visually-hidden" for="{{ $orderId }}">Ordering for {{ $dashboard['label'] }}</label>
                                            <div class="col-12 col-sm-6 col-lg-3">
                                                <input class="{{ inputClass($orderField, 'form-control form-control-sm') }}"
                                                    id="{{ $orderId }}" name="data[module_order][{{ $moduleKey }}]" type="number" min="0" max="65535" step="1"
                                                    value="{{ getValue($orderField, null, $values['data']['module_order'][$moduleKey] ?? null) }}"
                                                    placeholder="Default" {{ inputAttrs($orderField, $orderId) }}>
                                            </div>
                                            @error($orderField)<div class="invalid-feedback d-block" id="{{ $orderId }}-error">{{ $message }}</div>@enderror
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @error('data.module_order')<div class="invalid-feedback d-block mt-2">{{ $message }}</div>@enderror
                    @error('data.module_names')<div class="invalid-feedback d-block mt-2">{{ $message }}</div>@enderror
                </section>
            @endif
        @elseif ($setting->group === 'email')
            <div class="form-check mb-3">
                <input name="data[enabled]" type="hidden" value="0">
                <input class="{{ inputClass('data.enabled', 'form-check-input') }}" id="email-enabled" name="data[enabled]" type="checkbox" value="1" {{ getChecked(1, 'data.enabled', null, $values['data']['enabled'] ?? false) }} {{ inputAttrs('data.enabled', 'email-enabled', 'email-enabled-help') }}>
                <label class="form-check-label" for="email-enabled">Use these email settings</label>
                @error('data.enabled')<div class="invalid-feedback d-block" id="email-enabled-error">{{ $message }}</div>@enderror
            </div>
            <p class="app-form-section-note" id="email-enabled-help">When disabled, emails use the deployment mailer.</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="email-host">SMTP host</label>
                    <input class="{{ inputClass('data.host') }}" id="email-host" name="data[host]" type="text" value="{{ getValue('data.host', null, $values['data']['host'] ?? '') }}" maxlength="255" autocomplete="off" {{ inputAttrs('data.host', 'email-host') }}>
                    @error('data.host')<div class="invalid-feedback d-block" id="email-host-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="email-port">Port</label>
                    <input class="{{ inputClass('data.port') }}" id="email-port" name="data[port]" type="text" inputmode="numeric" pattern="[0-9]{1,5}" value="{{ getValue('data.port', null, $values['data']['port'] ?? 587) }}" maxlength="5" {{ inputAttrs('data.port', 'email-port') }}>
                    @error('data.port')<div class="invalid-feedback d-block" id="email-port-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="email-encryption">Encryption</label>
                    <select class="{{ inputClass('data.encryption', 'form-select') }}" id="email-encryption" name="data[encryption]" {{ inputAttrs('data.encryption', 'email-encryption') }}>
                        <option value="tls" {{ getSelected('tls', 'data.encryption', null, $values['data']['encryption'] ?? 'tls') }}>STARTTLS</option>
                        <option value="ssl" {{ getSelected('ssl', 'data.encryption', null, $values['data']['encryption'] ?? 'tls') }}>SSL/TLS</option>
                        <option value="none" {{ getSelected('none', 'data.encryption', null, $values['data']['encryption'] ?? 'tls') }}>None</option>
                    </select>
                    @error('data.encryption')<div class="invalid-feedback d-block" id="email-encryption-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email-from-address">From Email Address</label>
                    <input class="{{ inputClass('data.from_address') }}" id="email-from-address" name="data[from_address]" type="email" value="{{ getValue('data.from_address', null, $values['data']['from_address'] ?? '') }}" maxlength="255" autocomplete="email" {{ inputAttrs('data.from_address', 'email-from-address') }}>
                    @error('data.from_address')<div class="invalid-feedback d-block" id="email-from-address-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email-from-name">From Name</label>
                    <input class="{{ inputClass('data.from_name') }}" id="email-from-name" name="data[from_name]" type="text" value="{{ getValue('data.from_name', null, $values['data']['from_name'] ?? '') }}" maxlength="255" autocomplete="organization" {{ inputAttrs('data.from_name', 'email-from-name') }}>
                    @error('data.from_name')<div class="invalid-feedback d-block" id="email-from-name-error">{{ $message }}</div>@enderror
                </div>
            </div>
            @error('credentials')<div class="invalid-feedback d-block mt-3">{{ $message }}</div>@enderror
            <div class="row g-3 mt-0">
                @include('core::settings.credentials', ['credentialFields' => $credentialFields])
            </div>
        @elseif ($setting->group === 'sms')
            @php
                $smsBodyFormat = ($configuredCredentials['parameters'] ?? false) ? $values['data']['body_format'] : 'form';
                $showSmsAdvanced = $errors->hasAny([
                    'data.provider', 'data.method', 'data.body_format',
                    'data.success_field', 'data.success_value', 'data.failure_values',
                    'credentials.username', 'credentials.password', 'credentials.headers', 'credentials.parameters',
                ]);
            @endphp
            <div class="form-check mb-3">
                <input name="data[enabled]" type="hidden" value="0">
                <input class="{{ inputClass('data.enabled', 'form-check-input') }}" id="sms-enabled"
                    name="data[enabled]" type="checkbox" value="1"
                    {{ getChecked(1, 'data.enabled', null, $values['data']['enabled'] ?? false) }}
                    {{ inputAttrs('data.enabled', 'sms-enabled') }}>
                <label class="form-check-label" for="sms-enabled">Enable SMS</label>
                @error('data.enabled')<div class="invalid-feedback d-block" id="sms-enabled-error">{{ $message }}</div>@enderror
            </div>
            @error('credentials')<div class="invalid-feedback d-block mb-3">{{ $message }}</div>@enderror
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="sms-api-url">API URL</label>
                    <input class="{{ inputClass('data.api_url') }}" id="sms-api-url" name="data[api_url]" type="url"
                        value="{{ getValue('data.api_url', null, $values['data']['api_url'] ?? '') }}"
                        maxlength="2048" autocomplete="off" {{ inputAttrs('data.api_url', 'sms-api-url') }}>
                    @error('data.api_url')<div class="invalid-feedback d-block" id="sms-api-url-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="sms-sender-id">Sender ID</label>
                    <input class="{{ inputClass('data.sender_id') }}" id="sms-sender-id" name="data[sender_id]" type="text"
                        value="{{ getValue('data.sender_id', null, $values['data']['sender_id'] ?? '') }}"
                        maxlength="100" {{ inputAttrs('data.sender_id', 'sms-sender-id') }}>
                    @error('data.sender_id')<div class="invalid-feedback d-block" id="sms-sender-id-error">{{ $message }}</div>@enderror
                </div>
                @include('core::settings.credentials', ['credentialFields' => ['api_key' => $credentialFields['api_key']]])
            </div>

            <details class="border rounded p-3 mt-3" @if ($showSmsAdvanced) open @endif>
                <summary class="small fw-semibold">Advanced</summary>
                <div class="row g-3 mt-0">
                    <div class="col-md-6">
                        <label class="form-label" for="sms-provider">Provider Name</label>
                        <input class="{{ inputClass('data.provider') }}" id="sms-provider" name="data[provider]" type="text"
                            value="{{ getValue('data.provider', null, $values['data']['provider'] ?? '') }}"
                            maxlength="100" {{ inputAttrs('data.provider', 'sms-provider') }}>
                        @error('data.provider')<div class="invalid-feedback d-block" id="sms-provider-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="sms-method">Method</label>
                        <select class="{{ inputClass('data.method', 'form-select') }}" id="sms-method"
                            name="data[method]" {{ inputAttrs('data.method', 'sms-method') }}>
                            <option value="POST" {{ getSelected('POST', 'data.method', null, $values['data']['method'] ?? 'POST') }}>POST</option>
                            <option value="GET" {{ getSelected('GET', 'data.method', null, $values['data']['method'] ?? 'POST') }}>GET</option>
                        </select>
                        @error('data.method')<div class="invalid-feedback d-block" id="sms-method-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="sms-body-format">Format</label>
                        <select class="{{ inputClass('data.body_format', 'form-select') }}" id="sms-body-format"
                            name="data[body_format]" {{ inputAttrs('data.body_format', 'sms-body-format') }}>
                            <option value="json" {{ getSelected('json', 'data.body_format', null, $smsBodyFormat) }}>JSON</option>
                            <option value="form" {{ getSelected('form', 'data.body_format', null, $smsBodyFormat) }}>Form Encoded</option>
                        </select>
                        @error('data.body_format')<div class="invalid-feedback d-block" id="sms-body-format-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="sms-success-field">Success Response Field</label>
                        <input class="{{ inputClass('data.success_field') }}" id="sms-success-field" name="data[success_field]" type="text"
                            value="{{ getValue('data.success_field', null, $values['data']['success_field'] ?? '') }}"
                            maxlength="100" placeholder="response_code" {{ inputAttrs('data.success_field', 'sms-success-field', 'sms-success-help') }}>
                        @error('data.success_field')<div class="invalid-feedback d-block" id="sms-success-field-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="sms-success-value">Success Value</label>
                        <input class="{{ inputClass('data.success_value') }}" id="sms-success-value" name="data[success_value]" type="text"
                            value="{{ getValue('data.success_value', null, $values['data']['success_value'] ?? '') }}"
                            maxlength="100" placeholder="202" {{ inputAttrs('data.success_value', 'sms-success-value', 'sms-success-help') }}>
                        @error('data.success_value')<div class="invalid-feedback d-block" id="sms-success-value-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <p class="form-text mb-0" id="sms-success-help">Leave the response field blank to use HTTP success only. Otherwise match the field and value in your provider's JSON response.</p>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="sms-failure-values">Confirmed Rejection Value</label>
                        <input class="{{ inputClass('data.failure_values') }}" id="sms-failure-values" name="data[failure_values]" type="text"
                            value="{{ getValue('data.failure_values', null, $values['data']['failure_values'] ?? '') }}"
                            maxlength="1000" placeholder="false" {{ inputAttrs('data.failure_values', 'sms-failure-values', 'sms-failure-help') }}>
                        <div class="form-text" id="sms-failure-help">Comma-separated response values that confirm rejection in your provider's documentation. Leave blank when unsure; other unmatched responses remain uncertain.</div>
                        @error('data.failure_values')<div class="invalid-feedback d-block" id="sms-failure-values-error">{{ $message }}</div>@enderror
                    </div>
                    @include('core::settings.credentials', ['credentialFields' => array_diff_key($credentialFields, ['api_key' => true])])
                </div>
                <p class="form-text mb-0 mt-3">Match your provider's field names; keep <code>{to}</code> and <code>{message}</code>.</p>
            </details>
        @elseif ($setting->group === 'manual')
            <div>
                <label class="form-label" for="manual-instructions">Payment Instructions</label>
                <textarea
                    class="{{ inputClass('data.instructions') }}"
                    id="manual-instructions"
                    name="data[instructions]"
                    rows="1"
                    maxlength="4000"
                    {{ inputAttrs('data.instructions', 'manual-instructions', 'manual-instructions-help') }}
                >{{ getValue('data.instructions', null, $values['data']['instructions']) }}</textarea>

                @error('data.instructions')
                    <div class="invalid-feedback d-block" id="manual-instructions-error">{{ $message }}</div>
                @enderror
            </div>
            <section class="mt-3" aria-labelledby="manual-methods-heading" data-manual-method-editor>
                <input type="hidden" name="data[methods_present]" value="1">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <h3 class="h6 mb-1" id="manual-methods-heading">Manual Payment Method</h3>
                    {{-- <p class="form-text mb-0">Add a method and as many account/detail rows as needed. Details are shown to the payer.</p> --}}
                </div>
                <button class="btn btn-outline-primary btn-sm" type="button" data-manual-method-add>Add Method</button>
                </div>
                @error('data.methods')
                <div class="invalid-feedback d-block mb-3">{{ $message }}</div>
                @enderror
                <div data-manual-method-list>
                @foreach ($manualMethods as $methodIndex => $method)
                    <fieldset class="border rounded p-2 p-md-3 mb-2" data-manual-method-row data-method-index="{{ $methodIndex }}">
                        <legend class="float-none w-auto px-2 fs-6">Payment Method</legend>
                        <input type="hidden" name="data[methods][{{ $methodIndex }}][id]" value="{{ $method['id'] }}">
                        <div class="row g-2">
                            <div class="col-md-6 col-lg-6">
                                <label class="form-label" for="manual-method-{{ $methodIndex }}-name">Method Name</label>
                                <div class="input-group">
                                     <input class="{{ inputClass('data.methods.'.$methodIndex.'.name') }}"
                                    id="manual-method-{{ $methodIndex }}-name" name="data[methods][{{ $methodIndex }}][name]"
                                    value="{{ $method['name'] }}" maxlength="80" required
                                    {{ inputAttrs('data.methods.'.$methodIndex.'.name') }}>
                                @error('data.methods.'.$methodIndex.'.name')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                    <button class="btn btn-outline-danger" type="button" data-manual-method-remove><i class="fa-solid fa-trash-can"></i> Method</button>
                                </div>


                            </div>

                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                    <span class="form-label mb-0">Key/Value Details</span>
                                    <button class="btn btn-outline-success btn-sm" type="button" data-manual-detail-add>Add Detail</button>
                                </div>
                                <div class="row g-2 d-none d-md-flex mb-1" aria-hidden="true">
                                    <div class="col-md-5 small text-body-secondary">Label</div>
                                    <div class="col-md-5 small text-body-secondary">Value</div>
                                </div>
                                <div data-manual-method-details-list>
                                    @foreach ($method['details'] as $detailIndex => $detail)
                                        <div class="row g-2 align-items-end mb-2" data-manual-detail-row data-detail-index="{{ $detailIndex }}">
                                            <div class="col-md-5">
                                                <label class="form-label small mb-1 d-md-none" for="manual-method-{{ $methodIndex }}-detail-{{ $detailIndex }}-label">Label</label>
                                                <input class="{{ inputClass('data.methods.'.$methodIndex.'.details.'.$detailIndex.'.label') }}"
                                                    id="manual-method-{{ $methodIndex }}-detail-{{ $detailIndex }}-label"
                                                    name="data[methods][{{ $methodIndex }}][details][{{ $detailIndex }}][label]"
                                                    value="{{ $detail['label'] }}" maxlength="80"
                                                    aria-label="Label"
                                                    {{ inputAttrs('data.methods.'.$methodIndex.'.details.'.$detailIndex.'.label') }}>
                                                @error('data.methods.'.$methodIndex.'.details.'.$detailIndex.'.label')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-md-5">
                                                <label class="form-label small mb-1 d-md-none" for="manual-method-{{ $methodIndex }}-detail-{{ $detailIndex }}-value">Value</label>
                                                <input class="{{ inputClass('data.methods.'.$methodIndex.'.details.'.$detailIndex.'.value') }}"
                                                    id="manual-method-{{ $methodIndex }}-detail-{{ $detailIndex }}-value"
                                                    name="data[methods][{{ $methodIndex }}][details][{{ $detailIndex }}][value]"
                                                    value="{{ $detail['value'] }}" maxlength="1000"
                                                    aria-label="Value"
                                                    {{ inputAttrs('data.methods.'.$methodIndex.'.details.'.$detailIndex.'.value') }}>
                                                @error('data.methods.'.$methodIndex.'.details.'.$detailIndex.'.value')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-md-2">
                                                <button class="btn btn-outline-danger btn-sm" type="button" data-manual-detail-remove>Remove</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <template data-manual-detail-template>
                            <div class="row g-2 align-items-end mb-2" data-manual-detail-row data-detail-index="__DETAIL_INDEX__">
                                <div class="col-md-5">
                                    <label class="form-label" for="manual-method-__METHOD_INDEX__-detail-__DETAIL_INDEX__-label">Label</label>
                                    <input class="form-control" id="manual-method-__METHOD_INDEX__-detail-__DETAIL_INDEX__-label"
                                        name="data[methods][__METHOD_INDEX__][details][__DETAIL_INDEX__][label]" maxlength="80">
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label" for="manual-method-__METHOD_INDEX__-detail-__DETAIL_INDEX__-value">Value</label>
                                    <input class="form-control" id="manual-method-__METHOD_INDEX__-detail-__DETAIL_INDEX__-value"
                                        name="data[methods][__METHOD_INDEX__][details][__DETAIL_INDEX__][value]" maxlength="1000">
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-outline-danger btn-sm" type="button" data-manual-detail-remove>Remove</button>
                                </div>
                            </div>
                        </template>
                    </fieldset>
                @endforeach
                </div>
                <template data-manual-method-template>
                <fieldset class="border rounded p-2 p-md-3 mb-2" data-manual-method-row data-method-index="__METHOD_INDEX__">
                    <legend class="float-none w-auto px-2 fs-6">Payment Method</legend>
                    <input type="hidden" name="data[methods][__METHOD_INDEX__][id]" value="__METHOD_ID__">
                    <div class="row g-2">
                        <div class="col-md-6 col-lg-4">
                            <label class="form-label" for="manual-method-__METHOD_INDEX__-name">Method Name</label>
                            <input class="form-control" id="manual-method-__METHOD_INDEX__-name"
                                name="data[methods][__METHOD_INDEX__][name]" maxlength="80" required>
                        </div>
                        <div class="col-auto d-flex align-items-end">
                            <button class="btn btn-outline-danger btn-sm" type="button" data-manual-method-remove>Remove Method</button>
                        </div>
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                <span class="form-label mb-0">Key/Value Details</span>
                                <button class="btn btn-outline-secondary btn-sm" type="button" data-manual-detail-add>Add Detail</button>
                            </div>
                            <div class="row g-2 d-none d-md-flex mb-1" aria-hidden="true">
                                <div class="col-md-5 small text-body-secondary">Label</div>
                                <div class="col-md-5 small text-body-secondary">Value</div>
                            </div>
                            <div data-manual-method-details-list></div>
                        </div>
                    </div>
                    <template data-manual-detail-template>
                        <div class="row g-2 align-items-end mb-2" data-manual-detail-row data-detail-index="__DETAIL_INDEX__">
                            <div class="col-md-5">
                                <label class="form-label small mb-1 d-md-none" for="manual-method-__METHOD_INDEX__-detail-__DETAIL_INDEX__-label">Label</label>
                                <input class="form-control" id="manual-method-__METHOD_INDEX__-detail-__DETAIL_INDEX__-label"
                                    name="data[methods][__METHOD_INDEX__][details][__DETAIL_INDEX__][label]" maxlength="80" aria-label="Label">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small mb-1 d-md-none" for="manual-method-__METHOD_INDEX__-detail-__DETAIL_INDEX__-value">Value</label>
                                <input class="form-control" id="manual-method-__METHOD_INDEX__-detail-__DETAIL_INDEX__-value"
                                    name="data[methods][__METHOD_INDEX__][details][__DETAIL_INDEX__][value]" maxlength="1000" aria-label="Value">
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-outline-danger btn-sm" type="button" data-manual-detail-remove>Remove</button>
                            </div>
                        </div>
                    </template>
                </fieldset>
                </template>
            </section>
        @endif

    </fieldset>
    @if ($canUpdate)
        <div class="d-flex justify-content-end border-top pt-2 mt-3">
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-check me-2" aria-hidden="true"></i>Save</button>
        </div>
    @else
        <p class="small text-body-secondary mb-0 mt-3">You have read-only access to these settings.</p>
    @endif
</form>
