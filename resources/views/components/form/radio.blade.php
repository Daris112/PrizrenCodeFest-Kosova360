@props([
    'name',
    'label',
    'value',
    'id' => null,
    'help' => null,
    'required' => false,
])

@php
    $fieldId = $id ?? 'field-'.\Illuminate\Support\Str::slug($name.'-'.$value);
    $helpId = $help ? "{$fieldId}-help" : null;
@endphp

<label class="pc-check-row" for="{{ $fieldId }}">
    <input class="pc-check-input" type="radio" name="{{ $name }}" id="{{ $fieldId }}" value="{{ $value }}"
           @if ($required) required aria-required="true" @endif
           @if ($helpId) aria-describedby="{{ $helpId }}" @endif
           {{ $attributes }}>
    <span class="pc-check-copy">
        <span class="pc-label">{{ $label }}</span>
        @if ($help)
            <span class="pc-helper" id="{{ $helpId }}">{{ $help }}</span>
        @endif
    </span>
</label>
