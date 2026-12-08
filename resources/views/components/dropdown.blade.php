@props(['label'])

<details class="pc-dropdown" {{ $attributes }}>
    <summary>
        {{ $label }}
        <x-icon name="chevron-down" class="h-4 w-4" />
    </summary>
    <div class="pc-dropdown-panel">
        {{ $slot }}
    </div>
</details>
