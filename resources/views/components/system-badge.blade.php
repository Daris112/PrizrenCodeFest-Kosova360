@props(['system' => 'police'])

@php
    $systems = [
        'police' => ['label' => 'Police Services', 'icon' => 'shield'],
        'community' => ['label' => 'My Community', 'icon' => 'map-pin'],
        'together' => ['label' => 'Together Kosovo', 'icon' => 'heart-handshake'],
        'smart' => ['label' => 'Smart Kosovo', 'icon' => 'map'],
    ];
    $system = array_key_exists($system, $systems) ? $system : 'police';
@endphp

<span {{ $attributes->class(["pc-system-badge pc-system-badge--{$system}"]) }}>
    <x-icon :name="$systems[$system]['icon']" class="h-4 w-4" />
    {{ $slot->isNotEmpty() ? $slot : $systems[$system]['label'] }}
</span>
