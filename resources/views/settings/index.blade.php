<x-app-layout title="Settings">
    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <div class="space-y-8">
                @foreach ($groups as $group => $settings)
                    <div>
                        <h3 class="mb-4 text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ ucfirst($group) }}</h3>
                        <div class="space-y-4">
                            @foreach ($settings as $setting)
                                <div class="grid grid-cols-1 items-center gap-2 sm:grid-cols-3">
                                    <x-label :for="$setting->key" class="sm:col-span-1">
                                        {{ $setting->label() }}
                                    </x-label>
                                    <div class="sm:col-span-2">
                                        @if ($setting->key === 'store.state_code')
                                            <x-select :id="$setting->key" name="settings[{{ $setting->key }}]" :disabled="! auth()->user()->can('settings.update')">
                                                <option value="">Select the seller's GST state</option>
                                                @foreach (config('india.gst_states') as $code => $stateName)
                                                    <option value="{{ $code }}" @selected(old('settings.'.$setting->key, $setting->value) === (string) $code)>{{ $code }} — {{ $stateName }}</option>
                                                @endforeach
                                            </x-select>
                                        @elseif ($setting->type === 'boolean')
                                            <input type="hidden" name="settings[{{ $setting->key }}]" value="0">
                                            <x-checkbox :id="$setting->key" name="settings[{{ $setting->key }}]" value="1" :checked="(bool) old('settings.'.$setting->key, $setting->typedValue())" :disabled="! auth()->user()->can('settings.update')" />
                                        @else
                                            <x-input :id="$setting->key" name="settings[{{ $setting->key }}]" :value="old('settings.'.$setting->key, $setting->value)" :disabled="! auth()->user()->can('settings.update')" />
                                        @endif
                                        <x-input-error :messages="$errors->get('settings.'.$setting->key)" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            @can('settings.update')
                <div class="mt-8 flex justify-end">
                    <x-button>Save settings</x-button>
                </div>
            @endcan
        </form>
    </x-card>
</x-app-layout>
