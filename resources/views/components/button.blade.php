@props([
    'href' => null,
    'type' => 'button',
    'variant' => 'primary'
])

@php
    $baseClasses = 'inline-flex items-center border border-transparent rounded-md font-semibold text-xs uppercase tracking-widest focus:outline-none focus:ring-2 focus:ring-offset-2';
    $variantClasses = [
        'primary' => 'bg-gray-800 text-white hover:bg-gray-700 focus:ring-gray-500',
        'danger' => 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-500',
        'link-primary' => 'text-indigo-600 hover:text-indigo-900',
        'link-danger' => 'text-red-600 hover:text-red-900'
    ][$variant];
    
    // Only add default padding if no padding class is provided
    $hasCustomPadding = Str::contains($attributes->get('class', ''), ['p-', 'px-', 'py-']);
    $defaultPadding = $hasCustomPadding ? '' : 'px-4 py-2';
    $classes = $baseClasses . ' ' . $variantClasses . ' ' . $defaultPadding;
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif 