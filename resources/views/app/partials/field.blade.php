{{-- A labelled input. $name, $label, optional $type, $value, $attrs, $bag. --}}
@php($errorBag = $errors->getBag($bag ?? 'default'))
<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-gray-700">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type ?? 'text' }}" value="{{ ($type ?? 'text') === 'password' ? '' : old($name, $value ?? '') }}" {!! $attrs ?? '' !!}
           class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-base focus:border-indigo-500 focus:ring-indigo-500 {{ $errorBag->has($name) ? 'border-red-500' : '' }}">
    @if ($errorBag->has($name))
        <p class="mt-1 text-sm text-red-600">{{ $errorBag->first($name) }}</p>
    @endif
</div>
