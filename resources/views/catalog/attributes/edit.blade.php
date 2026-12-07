<x-app-layout :title="'Attribute: '.$attribute->name">
    <div class="grid max-w-4xl grid-cols-1 gap-6">
        <x-card title="Details">
            <form method="POST" action="{{ route('catalog.attributes.update', $attribute) }}">
                @csrf
                @method('PUT')
                @include('catalog.attributes._form')
                <div class="mt-6 flex justify-end gap-3">
                    <a href="{{ route('catalog.attributes.index') }}"><x-button type="button" variant="secondary">Back</x-button></a>
                    <x-button>Save changes</x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Values">
            @if ($attribute->values->isNotEmpty())
                <div class="mb-6 divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach ($attribute->values as $value)
                        <div class="flex flex-wrap items-end gap-3 py-3">
                            <form method="POST" action="{{ route('catalog.attributes.values.update', [$attribute, $value]) }}" class="flex flex-1 flex-wrap items-end gap-3">
                                @csrf
                                @method('PUT')
                                <div class="min-w-40 flex-1">
                                    <x-label :for="'value-'.$value->id" value="Value" class="sr-only" />
                                    <x-input :id="'value-'.$value->id" name="value" :value="$value->value" required />
                                </div>
                                <div class="w-24">
                                    <x-label :for="'position-'.$value->id" value="Position" class="sr-only" />
                                    <x-input :id="'position-'.$value->id" name="position" type="number" min="0" :value="$value->position" />
                                </div>
                                <x-button variant="secondary">Save</x-button>
                            </form>
                            <form method="POST" action="{{ route('catalog.attributes.values.destroy', [$attribute, $value]) }}" onsubmit="return confirm(@js('Delete the value '.$value->value.'?'))">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger">Delete</x-button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('catalog.attributes.values.store', $attribute) }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div class="min-w-40 flex-1">
                    <x-label for="new-value" value="New value" />
                    <div class="mt-1"><x-input id="new-value" name="value" :value="old('value')" placeholder="XL" required /></div>
                    <x-input-error :messages="$errors->get('value')" />
                </div>
                <x-button>Add value</x-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
