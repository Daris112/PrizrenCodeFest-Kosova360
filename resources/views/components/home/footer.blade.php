@php
    $footerGroups = [
        ['title' => __('navigation.quick_links'), 'links' => [
            ['label' => __('navigation.home'), 'route' => 'home'],
            ['label' => __('navigation.contact'), 'route' => 'contact'],
        ]],
        ['title' => __('navigation.services'), 'links' => [
            ['label' => __('navigation.police'), 'route' => 'police.index'],
            ['label' => __('navigation.community'), 'route' => 'community.index'],
            ['label' => __('navigation.track'), 'route' => 'police.reports.track'],
        ]],
        ['title' => __('navigation.participation'), 'links' => [
            ['label' => __('navigation.together'), 'route' => 'volunteering.index'],
            ['label' => __('home.discover_activities'), 'route' => 'volunteering.activities'],
            ['label' => __('home.propose_project'), 'route' => 'projects.index'],
        ]],
        ['title' => __('navigation.public_information'), 'links' => [
            ['label' => __('navigation.smart'), 'route' => 'smart.index'],
            ['label' => __('navigation.privacy'), 'route' => 'privacy'],
            ['label' => __('navigation.terms'), 'route' => 'terms'],
            ['label' => __('navigation.accessibility'), 'route' => 'accessibility'],
        ]],
    ];
@endphp

<footer class="pc-home-footer">
    <div class="pc-container">
        <div class="pc-home-footer-main">
            <div class="pc-home-footer-brand">
                <x-brand />
                <p>{{ __('home.footer_description') }}</p>
            </div>
            @foreach ($footerGroups as $group)
                <nav class="pc-footer-links" aria-label="{{ $group['title'] }}">
                    <h2>{{ $group['title'] }}</h2>
                    @foreach ($group['links'] as $link)
                        <a href="{{ route($link['route']) }}">{{ $link['label'] }}</a>
                    @endforeach
                </nav>
            @endforeach
            <div class="pc-footer-contact">
                <h2>{{ __('navigation.contact') }}</h2>
                <p>{{ __('home.contact_placeholder') }}</p>
                <x-language-selector :return-path="request()->getRequestUri()" />
            </div>
        </div>
        <div class="pc-home-footer-bottom">
            <span>© {{ date('Y') }} Kosova360. {{ __('home.footer_copyright') }}</span>
            <span>{{ __('home.demo_footer_note') }}</span>
        </div>
    </div>
</footer>
