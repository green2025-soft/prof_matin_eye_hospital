@php
    $field = 'medicines.'.$medicineIndex;
    $name = 'medicines['.$medicineIndex.']';
    $errorId = str_replace('.', '-', $field);
    $controlClass = 'form-control form-control-sm';
    $route = data_get($medicine, 'administration_route');
    $doseValue = data_get($medicine, 'dose');
    $instructionValue = data_get($medicine, 'instructions');
    $instructionChoices = ['খাওয়ার পরে', 'খাওয়ার আগে', 'Chewable'];
    $productId = data_get($medicine, 'product_id');
    $product = $medicineProducts->get($productId);
    $genericName = data_get($product, 'category.name', '');
    $dosageType = data_get($medicine, 'dosage_type') ?? data_get($product, 'dosage.name', '');
@endphp

<li class="prescription-medicine-row" id="{{ $errorId }}-row">
    <div class="rx-medicine-summary">
        <div class="rx-medicine-lines">
            <strong><span class="rx-medicine-name"></span><span class="rx-medicine-route"></span></strong>
            <div class="rx-medicine-schedule"></div>
            <div lang="bn"></div>
        </div>
        <button type="button" class="rx-edit" aria-label="Edit medicine"><i class="fa-solid fa-pencil"></i></button>
    </div>
    <div class="rx-medicine-heading">
        <div>
            <input type="hidden" name="{{ $name }}[product_id]" value="{{ $productId }}">
            <input name="{{ $name }}[medicine_name]" required maxlength="255" placeholder="Medicine name"
                aria-label="Medicine name" class="{{ inputClass($field.'.medicine_name', $controlClass) }}"
                value="{{ data_get($medicine, 'medicine_name') }}" {{ inputAttrs($field.'.medicine_name') }}>
            <span class="visually-hidden prescription-medicine-generic">{{ $genericName }}</span>
            @error($field.'.medicine_name')
                <span class="invalid-feedback d-block" id="{{ $errorId }}-medicine_name-error">{{ $message }}</span>
            @enderror
            @error($field.'.product_id')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
        <div>
            <select class="{{ inputClass($field.'.dosage_type', 'form-select form-select-sm') }} prescription-dosage-type"
                name="{{ $name }}[dosage_type]" aria-label="Medicine type" {{ inputAttrs($field.'.dosage_type') }}>
                @if (! filled($dosageType) || ! array_key_exists($dosageType, $dosageTypes))
                    <option value="{{ $dosageType }}" selected hidden>{{ $dosageType }}</option>
                @endif
                @foreach ($dosageTypes as $value => $label)
                    <option value="{{ $value }}" @selected($dosageType === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error($field.'.dosage_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div>
            <select class="{{ inputClass($field.'.administration_route', 'form-select form-select-sm') }}"
                name="{{ $name }}[administration_route]" aria-label="Route or eye"
                {{ inputAttrs($field.'.administration_route') }}>
                <option value="">Route</option>
                @foreach ($administrationRoutes as $choice)
                    <option value="{{ $choice }}" @selected($choice === $route)>{{ $choice }}</option>
                @endforeach
            </select>
            @error($field.'.administration_route')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <button class="rx-confirm" type="button" aria-label="Confirm medicine">
            <i class="fa-solid fa-check" aria-hidden="true"></i>
        </button>
        <button class="rx-delete prescription-medicine-remove" type="button" aria-label="Remove medicine">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>
    <div class="rx-medicine-body">
        <div class="rx-medicine-directions">
            <div>
                <label class="visually-hidden" for="{{ $errorId }}-frequency">Dosage (EN)</label>
                <input id="{{ $errorId }}-frequency" name="{{ $name }}[frequency]" maxlength="100" lang="en"
                    class="{{ inputClass($field.'.frequency', $controlClass) }} prescription-frequency-value"
                    placeholder="English dosage" autocomplete="off" value="{{ data_get($medicine, 'frequency') }}"
                    {{ inputAttrs($field.'.frequency') }}>
                @error($field.'.frequency')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="visually-hidden" for="{{ $errorId }}-duration">Duration</label>
                <input id="{{ $errorId }}-duration" name="{{ $name }}[duration]" maxlength="100" placeholder="Duration"
                    class="{{ inputClass($field.'.duration', $controlClass) }} prescription-duration-value"
                    value="{{ data_get($medicine, 'duration') }}" {{ inputAttrs($field.'.duration') }}>
                @error($field.'.duration')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="visually-hidden" for="{{ $errorId }}-directions_bn">Dosage (BN)</label>
                <input id="{{ $errorId }}-directions_bn" name="{{ $name }}[directions_bn]" maxlength="255" lang="bn"
                    class="{{ inputClass($field.'.directions_bn', $controlClass) }}" placeholder="বাংলায় ডোজ"
                    value="{{ data_get($medicine, 'directions_bn') }}" {{ inputAttrs($field.'.directions_bn') }}>
                @error($field.'.directions_bn')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="visually-hidden" for="{{ $errorId }}-instructions">Instruction (BN)</label>
                <input id="{{ $errorId }}-instructions" name="{{ $name }}[instructions]" maxlength="255" lang="bn"
                    class="{{ inputClass($field.'.instructions', $controlClass) }}" placeholder="বাংলায় নির্দেশনা"
                    value="{{ $instructionValue }}" {{ inputAttrs($field.'.instructions') }}>
                <div @class(['prescription-instruction-error', 'invalid-feedback d-block' => $errors->has($field.'.instructions')])
                    id="{{ $errorId }}-instructions-error" role="alert">
                    @error($field.'.instructions'){{ $message }}@enderror
                </div>
            </div>
        </div>
        <details class="rx-medicine-tools" @if ($errors->has($field.'.dose')) open @endif>
            <summary title="Dose presets, units and instructions (F4)">
                <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                <span class="visually-hidden">Dose presets, units and instructions</span>
            </summary>
            <div class="rx-medicine-presets">
                <div class="prescription-application-dose" hidden>
                    <div class="row g-2">
                        <div class="col-7">
                            <label class="form-label" for="{{ $errorId }}-application-amount">পরিমাণ</label>
                            <div class="input-group input-group-sm flex-nowrap">
                                <input class="form-control prescription-application-amount" type="text" inputmode="decimal"
                                    id="{{ $errorId }}-application-amount" form="prescription-form" maxlength="30" autocomplete="off">
                                <span class="input-group-text prescription-application-unit">ফোঁটা করে</span>
                            </div>
                        </div>
                        <div class="col-5">
                            <label class="form-label" for="{{ $errorId }}-application-times">দিনে</label>
                            <div class="input-group input-group-sm flex-nowrap">
                                <input class="form-control prescription-application-times" type="text" inputmode="numeric"
                                    id="{{ $errorId }}-application-times" form="prescription-form" maxlength="3" pattern="[0-9০-৯]+" autocomplete="off">
                                <span class="input-group-text">বার</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="dropdown prescription-dose-menu">
                    <button class="btn btn-sm dropdown-toggle prescription-frequency-mode" type="button"
                        data-bs-toggle="dropdown" aria-expanded="false">Dose</button>
                    <ul class="dropdown-menu" role="menu">
                        @foreach ($doseOptions as $doseOption)
                            <li>
                                <button class="dropdown-item prescription-dose-preset" type="button"
                                    role="menuitem" value="{{ $doseOption->name }}">{{ $doseOption->name }}</button>
                            </li>
                        @endforeach
                        @if ($doseOptions->isNotEmpty())
                            <li><hr class="dropdown-divider"></li>
                        @endif
                        <li>
                            <button class="dropdown-item prescription-custom-dose" type="button"
                                role="menuitem">Custom dose</button>
                        </li>
                    </ul>
                </div>
                <div class="app-prescription-food-options" role="group" aria-label="Food instructions">
                    <button class="prescription-food-instruction" type="button" aria-pressed="false">
                        খাওয়ার পরে
                    </button>
                    <button class="prescription-food-instruction" type="button" aria-pressed="false" tabindex="-1">
                        খাওয়ার আগে
                    </button>
                </div>
                <div class="prescription-dose-field">
                    <div class="dropdown prescription-unit-picker">
                        <button id="{{ $errorId }}-dose" type="button" value="{{ $doseValue }}"
                            class="{{ inputClass($field.'.dose', 'btn btn-sm dropdown-toggle prescription-unit-toggle') }}"
                            aria-expanded="false" aria-controls="prescription-unit-palette"
                            aria-keyshortcuts="F4" title="Unit (F4)"
                            {{ inputAttrs($field.'.dose') }}>
                            <span class="prescription-unit-label">{{ filled($doseValue) ? $doseValue : 'Unit' }}</span>
                        </button>
                    </div>
                    <input type="hidden" name="{{ $name }}[dose]" form="prescription-form" value="{{ $doseValue }}">
                    @error($field.'.dose')
                        <div class="invalid-feedback d-block" id="{{ $errorId }}-dose-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="prescription-duration-field">
                    <label class="form-label" for="{{ $errorId }}-duration-count">Duration</label>
                    <div class="prescription-duration-controls d-flex align-items-center">
                        <input class="form-control form-control-sm prescription-duration-count" type="number"
                            id="{{ $errorId }}-duration-count" form="prescription-form" min="1" step="1">
                        <select class="form-select form-select-sm prescription-duration-unit" aria-label="Duration unit">
                            <option value="days">দিন</option>
                            <option value="weeks">সপ্তাহ</option>
                            <option value="months">মাস</option>
                            <option value="years">বছর</option>
                            <option value="continue">চলবে</option>
                            <option value="custom">Custom</option>
                        </select>
                    </div>
                </div>
                <div class="app-prescription-instruction-row">
                    <label class="visually-hidden" for="{{ $errorId }}-instruction-search">
                        Search medicine instructions
                    </label>
                    <select id="{{ $errorId }}-instruction-search"
                        class="form-select prescription-instruction-search"
                        data-url="{{ route('prescription.options.selector', ['section' => 'medicine_instruction']) }}"
                        @if ($canCreateOptions) data-create-url="{{ route('prescription.options.store') }}" @endif>
                        <option value=""></option>
                        @foreach ($instructionChoices as $choice)
                            <option value="{{ $choice }}" @selected($instructionValue === $choice)>{{ $choice }}</option>
                        @endforeach
                        @if (filled($instructionValue) && ! in_array($instructionValue, $instructionChoices, true))
                            <option value="{{ $instructionValue }}" selected>{{ $instructionValue }}</option>
                        @endif
                    </select>
                </div>
            </div>
        </details>
    </div>
</li>
