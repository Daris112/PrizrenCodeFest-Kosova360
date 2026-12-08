@props(['icon', 'label', 'href' => null, 'variant' => 'default', 'disabled' => false])

@php
    $class = 'pc-icon-btn';
    if ($variant === 'primary') {
        $class .= ' pc-btn--primary';
    }
@endphp

@if ($href && !$disabled)
    <a href="{{ $href }}" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->class([$class]) }}>
        <x-icon :name="$icon" />
    </a>
@elseif ($href)
    <span aria-disabled="true" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->class([$class]) }}>
        <x-icon :name="$icon" />
    </span>
@else
    <button type="button" aria-label="{{ $label }}" title="{{ $label }}" @disabled($disabled) {{ $attributes->class([$class]) }}>
        <x-icon :name="$icon" />
    </button>
@endif
