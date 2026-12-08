@php
    $coupon = $coupon ?? null;
    $tz = config('shop.timezone');
    $local = fn ($date) => $date?->timezone($tz)->format('Y-m-d\TH:i');
@endphp

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <x-label for="code" value="Code *" />
        <div class="mt-1"><x-input id="code" name="code" :value="old('code', $coupon?->code)" required maxlength="40" class="font-mono uppercase" placeholder="DIWALI10" /></div>
        <x-input-error :messages="$errors->get('code')" />
    </div>

    <div>
        <x-label for="description" value="Description" />
        <div class="mt-1"><x-input id="description" name="description" :value="old('description', $coupon?->description)" placeholder="Shown to staff only" /></div>
        <x-input-error :messages="$errors->get('description')" />
    </div>

    <div>
        <x-label for="type" value="Type *" />
        <div class="mt-1">
            <x-select id="type" name="type">
                @foreach (\App\Modules\Marketing\Enums\CouponType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(old('type', $coupon?->type?->value ?? 'percent') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </x-select>
        </div>
        <x-input-error :messages="$errors->get('type')" />
    </div>

    <div>
        <x-label for="value" value="Value * (% or ₹)" />
        <div class="mt-1"><x-input id="value" name="value" type="number" step="0.01" min="0.01" :value="old('value', $coupon?->value)" required /></div>
        <x-input-error :messages="$errors->get('value')" />
    </div>

    <div>
        <x-label for="min_subtotal" value="Minimum goods subtotal (₹)" />
        <div class="mt-1"><x-input id="min_subtotal" name="min_subtotal" type="number" step="0.01" min="0" :value="old('min_subtotal', $coupon?->min_subtotal)" /></div>
        <x-input-error :messages="$errors->get('min_subtotal')" />
    </div>

    <div>
        <x-label for="max_discount" value="Largest discount (₹, percentage coupons)" />
        <div class="mt-1"><x-input id="max_discount" name="max_discount" type="number" step="0.01" min="0.01" :value="old('max_discount', $coupon?->max_discount)" /></div>
        <x-input-error :messages="$errors->get('max_discount')" />
    </div>

    <div>
        <x-label for="usage_limit" value="Total uses allowed" />
        <div class="mt-1"><x-input id="usage_limit" name="usage_limit" type="number" min="1" :value="old('usage_limit', $coupon?->usage_limit)" placeholder="No limit" /></div>
        <x-input-error :messages="$errors->get('usage_limit')" />
    </div>

    <div>
        <x-label for="per_customer_limit" value="Uses per customer" />
        <div class="mt-1"><x-input id="per_customer_limit" name="per_customer_limit" type="number" min="1" :value="old('per_customer_limit', $coupon?->per_customer_limit)" placeholder="No limit" /></div>
        <x-input-error :messages="$errors->get('per_customer_limit')" />
    </div>

    <div>
        <x-label for="starts_at" value="Starts ({{ $tz }})" />
        <div class="mt-1"><x-input id="starts_at" name="starts_at" type="datetime-local" :value="old('starts_at', $local($coupon?->starts_at))" /></div>
        <x-input-error :messages="$errors->get('starts_at')" />
    </div>

    <div>
        <x-label for="ends_at" value="Ends ({{ $tz }})" />
        <div class="mt-1"><x-input id="ends_at" name="ends_at" type="datetime-local" :value="old('ends_at', $local($coupon?->ends_at))" /></div>
        <x-input-error :messages="$errors->get('ends_at')" />
    </div>

    <div class="sm:col-span-2">
        <input type="hidden" name="is_active" value="0">
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
            <x-checkbox name="is_active" value="1" :checked="(bool) old('is_active', $coupon?->is_active ?? true)" />
            Active
        </label>
    </div>
</div>
