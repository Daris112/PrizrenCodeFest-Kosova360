@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'disabled' => false,
])

@php
    $variant = in_array($variant, ['primary', 'secondary', 'outline', 'community', 'ghost', 'danger'], true) ? $variant : 'primary';
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $buttonClass = "pc-btn pc-btn--{$variant} pc-btn--{$size}";
@endphp

@if ($href && !$disabled)
    <a href="{{ $href }}" {{ $attributes->class([$buttonClass]) }}>{{ $slot }}</a>
@elseif ($href)
    <span aria-disabled="true" {{ $attributes->class([$buttonClass]) }}>{{ $slot }}</span>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->class([$buttonClass]) }}>
        {{ $slot }}
    </button>
@endif
