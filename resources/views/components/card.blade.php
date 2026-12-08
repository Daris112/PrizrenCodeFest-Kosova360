@props(['padding' => 'md'])

@php
    $padding = in_array($padding, ['none', 'sm', 'md', 'lg'], true) ? $padding : 'md';
@endphp

<article {{ $attributes->class(["pc-card pc-card--padding-{$padding}"]) }}>
    @if (isset($header) && $header->isNotEmpty())
        <header class="pc-card-header">{{ $header }}</header>
    @endif
    {{ $slot }}
    @if (isset($footer) && $footer->isNotEmpty())
        <footer class="pc-card-footer">{{ $footer }}</footer>
    @endif
</article>
