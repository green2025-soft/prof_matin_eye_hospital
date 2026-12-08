@if ($checkout['manualInstructions'])
    <p class="text-break">{{ $checkout['manualInstructions'] }}</p>
@endif

@if ($checkout['manualMethods'] !== [])
    <div class="mb-2">
        <label class="form-label" for="manual-method">Manual Payment Method</label>
        <select class="{{ inputClass('manual_method_id', 'form-select') }}" id="manual-method" name="manual_method_id"
            required data-manual-method {{ inputAttrs('manual_method_id', 'manual-method') }}>
            <option value="">Select a Method</option>
            @foreach ($checkout['manualMethods'] as $method)
                <option value="{{ $method['id'] }}"
                    {{ getSelected($method['id'], 'manual_method_id', null, $checkout['manualMethods'][0]['id']) }}>
                    {{ $method['name'] }}
                </option>
            @endforeach
        </select>
        @error('manual_method_id')
            <div class="invalid-feedback d-block" id="manual-method-error">{{ $message }}</div>
        @enderror
    </div>
    <div class="mb-2" data-manual-method-details>
        @foreach ($checkout['manualMethods'] as $method)
            <div data-manual-method-id="{{ $method['id'] }}"
                @if (getValue('manual_method_id', null, $checkout['manualMethods'][0]['id']) !== $method['id']) hidden @endif>
                @if ($method['details'] !== [])
                    <table class="table table-bordered">
                        <tbody>
                            @foreach ($method['details'] as $detail)
                            <tr>
                                <th>{{ $detail['label'] }}</th>
                                <td style="background: transparent">{{ $detail['value'] }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endforeach
    </div>
@endif

<div class="mb-2">
    <label class="form-label" for="submitted_reference">
        Transaction ID / Reference
    </label>
    <input class="{{ inputClass('submitted_reference') }}" id="submitted_reference" name="submitted_reference"
        value="{{ getValue('submitted_reference') }}" maxlength="190" autocomplete="off"
        {{ inputAttrs('submitted_reference', 'submitted_reference', 'manual-payment-help') }}>
    @error('submitted_reference')
        <div class="invalid-feedback d-block" id="submitted_reference-error">{{ $message }}</div>
    @enderror
</div>

<div class="mb-2">
    <label class="form-label" for="payment-proof">Payment Slip </label>
    <input class="{{ inputClass('proof') }}" id="payment-proof" name="proof" type="file"
        accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
        {{ inputAttrs('proof', 'payment-proof', 'payment-proof-help') }}>
    {{-- <div class="form-text" id="payment-proof-help">JPG, PNG or PDF up to 5 MB. Stored privately for authorized reviewers.</div> --}}
    @error('proof')
        <div class="invalid-feedback d-block" id="payment-proof-error">{{ $message }}</div>
    @enderror
</div>

<div>
    <label class="form-label" for="payment-notes">Payment Note </label>
    <textarea class="{{ inputClass('notes') }}" id="payment-notes" name="notes" rows="1" maxlength="500"
        {{ inputAttrs('notes', 'payment-notes') }}>{{ getValue('notes') }}</textarea>
    @error('notes')
        <div class="invalid-feedback d-block" id="payment-notes-error">{{ $message }}</div>
    @enderror
</div>
