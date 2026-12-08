@props([
    'name',
    'label',
    'id' => null,
    'value' => '1',
    'help' => null,
    'error' => null,
    'required' => false,
])

@php
    $fieldId = $id ?? 'field-'.\Illuminate\Support\Str::slug($name);
    $errorMessage = $error ?? $errors->first($name);
    $describedBy = collect([$help ? "{$fieldId}-help" : null, $errorMessage ? "{$fieldId}-error" : null])->filter()->implode(' ');
@endphp

<div class="pc-field">
    <label class="pc-check-row" for="{{ $fieldId }}">
        <input class="pc-check-input" type="checkbox" name="{{ $name }}" id="{{ $fieldId }}" value="{{ $value }}"
               @if ($required) required aria-required="true" @endif
               @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
               @if ($errorMessage) aria-invalid="true" @endif
               {{ $attributes }}>
        <span class="pc-check-copy">
            <span class="pc-label">
                {{ $label }}
                @if ($required)
                    <span class="pc-required" aria-hidden="true">*</span><span class="sr-only"> required</span>
                @endif
            </span>
            @if ($help)
                <span class="pc-helper" id="{{ $fieldId }}-help">{{ $help }}</span>
            @endif
        </span>
    </label>
    @if ($errorMessage)
        <p class="pc-field-error" id="{{ $fieldId }}-error">{{ $errorMessage }}</p>
    @endif
</div>
