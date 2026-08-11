<x-mobile-layout title="New customer">
    <a href="{{ route('mobile.customers') }}" class="mb-3 inline-block text-sm text-indigo-600 dark:text-indigo-400">&larr; Cancel</a>

    <form method="POST" action="{{ route('mobile.customers.store') }}" class="space-y-4 rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
        @csrf

        <div>
            <x-label for="name" value="Name *" />
            <div class="mt-1"><x-input id="name" name="name" :value="old('name')" required /></div>
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div>
            <x-label for="company" value="Company" />
            <div class="mt-1"><x-input id="company" name="company" :value="old('company')" /></div>
            <x-input-error :messages="$errors->get('company')" />
        </div>

        <div>
            <x-label for="email" value="Email" />
            <div class="mt-1"><x-input id="email" name="email" type="email" :value="old('email')" /></div>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-label for="phone" value="Phone" />
            <div class="mt-1"><x-input id="phone" name="phone" type="tel" :value="old('phone')" /></div>
            <x-input-error :messages="$errors->get('phone')" />
        </div>

        <div>
            <x-label for="status" value="Status *" />
            <div class="mt-1">
                <x-select id="status" name="status" required>
                    @foreach (\App\Modules\Customer\Enums\CustomerStatus::options() as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', 'lead') === $value)>{{ $label }}</option>
                    @endforeach
                </x-select>
            </div>
            <x-input-error :messages="$errors->get('status')" />
        </div>

        <div>
            <x-label for="notes" value="Notes" />
            <div class="mt-1"><x-textarea id="notes" name="notes" rows="3">{{ old('notes') }}</x-textarea></div>
            <x-input-error :messages="$errors->get('notes')" />
        </div>

        <x-button class="w-full py-3">Create customer</x-button>
    </form>
</x-mobile-layout>
