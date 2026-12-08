@props([
    'name',
    'label' => null,
    'id' => null,
    'help' => null,
    'error' => null,
    'required' => false,
    'rows' => 5,
])

@php
    $fieldId = $id ?? 'field-'.\Illuminate\Support\Str::slug($name);
    $errorMessage = $error ?? $errors->first($name);
    $describedBy = collect([$help ? "{$fieldId}-help" : null, $errorMessage ? "{$fieldId}-error" : null])->filter()->implode(' ');
@endphp

<div class="pc-field">
    @if ($label)
        <label class="pc-label" for="{{ $fieldId }}">
            {{ $label }}
            @if ($required)
                <span class="pc-required" aria-hidden="true">*</span><span class="sr-only"> required</span>
            @endif
        </label>
    @endif
    <textarea name="{{ $name }}" id="{{ $fieldId }}" rows="{{ $rows }}"
              @if ($required) required aria-required="true" @endif
              @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
              @if ($errorMessage) aria-invalid="true" @endif
              {{ $attributes->class(['pc-input', 'pc-textarea']) }}>{{ $slot }}</textarea>
    @if ($help)
        <p class="pc-helper" id="{{ $fieldId }}-help">{{ $help }}</p>
    @endif
    @if ($errorMessage)
        <p class="pc-field-error" id="{{ $fieldId }}-error">{{ $errorMessage }}</p>
    @endif
</div>
