@php($customer = $customer ?? null)

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <x-label for="name" value="Name *" />
        <div class="mt-1"><x-input id="name" name="name" :value="old('name', $customer?->name)" required /></div>
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div>
        <x-label for="company" value="Company" />
        <div class="mt-1"><x-input id="company" name="company" :value="old('company', $customer?->company)" /></div>
        <x-input-error :messages="$errors->get('company')" />
    </div>

    <div>
        <x-label for="email" value="Email" />
        <div class="mt-1"><x-input id="email" name="email" type="email" :value="old('email', $customer?->email)" /></div>
        <x-input-error :messages="$errors->get('email')" />
    </div>

    <div>
        <x-label for="phone" value="Phone" />
        <div class="mt-1"><x-input id="phone" name="phone" :value="old('phone', $customer?->phone)" /></div>
        <x-input-error :messages="$errors->get('phone')" />
    </div>

    <div>
        <x-label for="address" value="Address" />
        <div class="mt-1"><x-input id="address" name="address" :value="old('address', $customer?->address)" /></div>
        <x-input-error :messages="$errors->get('address')" />
    </div>

    <div>
        <x-label for="city" value="City" />
        <div class="mt-1"><x-input id="city" name="city" :value="old('city', $customer?->city)" /></div>
        <x-input-error :messages="$errors->get('city')" />
    </div>

    <div>
        <x-label for="country" value="Country" />
        <div class="mt-1"><x-input id="country" name="country" :value="old('country', $customer?->country)" /></div>
        <x-input-error :messages="$errors->get('country')" />
    </div>

    <div>
        <x-label for="status" value="Status *" />
        <div class="mt-1">
            <x-select id="status" name="status" required>
                @foreach (\App\Modules\Customer\Enums\CustomerStatus::options() as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $customer?->status?->value ?? 'lead') === $value)>{{ $label }}</option>
                @endforeach
            </x-select>
        </div>
        <x-input-error :messages="$errors->get('status')" />
    </div>

    <div class="sm:col-span-2">
        <x-label for="notes" value="Notes" />
        <div class="mt-1"><x-textarea id="notes" name="notes" rows="4">{{ old('notes', $customer?->notes) }}</x-textarea></div>
        <x-input-error :messages="$errors->get('notes')" />
    </div>
</div>
