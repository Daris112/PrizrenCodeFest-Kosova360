@props([
    'name',
    'label',
    'id' => null,
    'accept' => null,
    'multiple' => false,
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
    <label class="pc-label" for="{{ $fieldId }}">
        {{ $label }}
        @if ($required)
            <span class="pc-required" aria-hidden="true">*</span><span class="sr-only"> required</span>
        @endif
    </label>
    <label class="pc-upload" for="{{ $fieldId }}">
        <input type="file" name="{{ $name }}{{ $multiple ? '[]' : '' }}" id="{{ $fieldId }}"
               @if ($accept) accept="{{ $accept }}" @endif
               @if ($multiple) multiple @endif
               @if ($required) required aria-required="true" @endif
               @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
               @if ($errorMessage) aria-invalid="true" @endif
               {{ $attributes }}>
        <span class="pc-upload-content">
            <x-icon name="upload" class="mx-auto mb-2 h-6 w-6" />
            <span class="block font-semibold text-primary">{{ $multiple ? __('community_ui.choose_files') : __('community_ui.choose_file') }}</span>
            <span class="pc-small">{{ __('community_ui.select_device') }}{{ $multiple ? ' · '.__('community_ui.multiple_allowed') : '' }}</span>
        </span>
    </label>
    @if ($help)
        <p class="pc-helper" id="{{ $fieldId }}-help">{{ $help }}</p>
    @endif
    @if ($errorMessage)
        <p class="pc-field-error" id="{{ $fieldId }}-error">{{ $errorMessage }}</p>
    @endif
</div>
