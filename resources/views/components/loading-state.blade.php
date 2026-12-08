@props(['label' => 'Loading'])

<div role="status" aria-live="polite" {{ $attributes->class(['pc-loading']) }}>
    <span class="pc-spinner" aria-hidden="true"></span>
    <span>{{ $label }}</span>
</div>
