@props(['tabs', 'active' => null, 'label' => 'Section navigation'])

<nav class="pc-tabs" aria-label="{{ $label }}">
    @foreach ($tabs as $tab)
        @php($isActive = ($tab['id'] ?? null) === $active)
        <a class="pc-tab" href="{{ $tab['href'] }}"
           @if ($isActive) aria-current="page" @endif>
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
