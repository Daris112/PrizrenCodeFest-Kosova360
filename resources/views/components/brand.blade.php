@props(['href' => '/'])

<a {{ $attributes->class(['pc-brand']) }} href="{{ $href }}" aria-label="{{ __('navigation.brand_home') }}">
    <span class="pc-brand-mark">
        <img src="{{ asset('images/golden-kosovo-unity-emblem.webp') }}" alt="" width="48" height="48" decoding="async">
    </span>
    <span class="pc-brand-text">
        <span class="pc-brand-name">Kosova<span class="pc-brand-accent">360</span></span>
        <span class="pc-brand-region">{{ __('navigation.brand_region') }}</span>
    </span>
</a>
