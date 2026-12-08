@props([
    'title' => null,
    'description' => 'A trusted digital service connecting people, police, and municipalities across Kosovo.',
    'current' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description }}">
    <meta name="theme-color" content="var(--pc-brand-dark)">
    <link rel="icon" type="image/webp" href="{{ asset('images/golden-kosovo-unity-emblem.webp') }}">
    <title>{{ $title ? $title.' | '.config('app.name') : config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/css/overhaul.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body data-authenticated="{{ auth()->check() ? 'true' : 'false' }}" data-login-url="{{ route('login') }}">
    <div class="pc-scroll-progress" aria-hidden="true"><span id="pc-scroll-progress-bar"></span></div>
    <a class="pc-skip-link" href="#main-content">{{ __('navigation.skip_to_content') }}</a>
    <x-site-header :current="$current" />
    <main id="main-content">
        {{ $slot }}
    </main>
    @if (isset($footer) && $footer->isNotEmpty())
        {{ $footer }}
    @else
        <footer class="pc-site-footer">
            <div class="pc-container pc-footer-row">
                <x-brand />
                <p>{{ __('home.footer_description') }}</p>
            </div>
        </footer>
    @endif
    @unless (request()->routeIs('intelligence.*'))
        <x-intelligence.widget />
    @endunless
    @stack('scripts')
</body>
</html>
