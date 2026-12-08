@props([
    'name' => 'search',
    'label' => 'Search',
    'id' => null,
    'placeholder' => 'Search',
    'help' => null,
])

@php
    $fieldId = $id ?? 'field-'.\Illuminate\Support\Str::slug($name);
@endphp

<div class="pc-field">
    <label class="pc-label" for="{{ $fieldId }}">{{ $label }}</label>
    <div class="pc-search-wrap">
        <x-icon name="search" class="pc-search-icon h-5 w-5" />
        <input type="search" name="{{ $name }}" id="{{ $fieldId }}" placeholder="{{ $placeholder }}"
               @if ($help) aria-describedby="{{ $fieldId }}-help" @endif
               {{ $attributes->class(['pc-input']) }}>
    </div>
    @if ($help)
        <p class="pc-helper" id="{{ $fieldId }}-help">{{ $help }}</p>
    @endif
</div>
