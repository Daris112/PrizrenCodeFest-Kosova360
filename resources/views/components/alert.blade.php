@props(['type' => 'info', 'title' => null])

@php
    $type = in_array($type, ['success', 'warning', 'danger', 'info'], true) ? $type : 'info';
    $icons = ['success' => 'check', 'warning' => 'alert-triangle', 'danger' => 'alert-triangle', 'info' => 'info'];
    $role = in_array($type, ['danger', 'warning'], true) ? 'alert' : 'status';
@endphp

<div role="{{ $role }}" {{ $attributes->class(["pc-alert pc-alert--{$type}"]) }}>
    <x-icon :name="$icons[$type]" class="pc-alert__icon h-5 w-5" />
    <div class="pc-alert__content">
        @if ($title)
            <p class="pc-alert__title">{{ $title }}</p>
        @endif
        <div class="pc-alert__body">{{ $slot }}</div>
    </div>
</div>
