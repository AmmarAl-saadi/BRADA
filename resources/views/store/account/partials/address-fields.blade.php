@php($address = $address ?? null)

<div>
    <label class="field-label">{{ __('account.label') }}</label>
    <input name="label" required class="field-input" value="{{ old('label', $address->label ?? 'Home') }}" placeholder="{{ __('account.label_hint') }}">
</div>
<div>
    <label class="field-label">{{ __('checkout.name') }}</label>
    <input name="name" required class="field-input" value="{{ old('name', $address->name ?? auth()->user()->name) }}">
</div>
<div>
    <label class="field-label">{{ __('checkout.phone') }}</label>
    <input name="phone" required class="field-input" value="{{ old('phone', $address->phone ?? auth()->user()->phone) }}">
</div>
<div>
    <label class="field-label">{{ __('checkout.governorate') }}</label>
    <select name="governorate" required class="field-input">
        @foreach($governorates as $governorate)
            <option value="{{ $governorate }}" @selected(old('governorate', $address->governorate ?? null) === $governorate)>{{ $governorate }}</option>
        @endforeach
    </select>
</div>
<div>
    <label class="field-label">{{ __('checkout.city') }}</label>
    <input name="city" required class="field-input" value="{{ old('city', $address->city ?? '') }}">
</div>
<div class="sm:col-span-2">
    <label class="field-label">{{ __('checkout.line1') }}</label>
    <input name="line1" required class="field-input" value="{{ old('line1', $address->line1 ?? '') }}">
</div>
<div class="sm:col-span-2">
    <label class="field-label">{{ __('checkout.line2') }}</label>
    <input name="line2" class="field-input" value="{{ old('line2', $address->line2 ?? '') }}">
</div>
<label class="flex items-center gap-2 text-sm sm:col-span-2">
    <input type="checkbox" name="is_default" value="1" class="rounded border-line text-primary focus:ring-primary"
           @checked(old('is_default', $address->is_default ?? false))>
    {{ __('account.make_default') }}
</label>
