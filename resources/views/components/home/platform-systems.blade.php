@php
    $systems = [
        ['key' => 'police', 'icon' => 'shield', 'route' => 'police.index', 'tone' => 'police'],
        ['key' => 'community', 'icon' => 'building', 'route' => 'community.index', 'tone' => 'community'],
        ['key' => 'together', 'icon' => 'heart-handshake', 'route' => 'volunteering.index', 'tone' => 'together'],
        ['key' => 'smart', 'icon' => 'map', 'route' => 'smart.index', 'tone' => 'smart'],
    ];
@endphp

<section id="services" class="pc-home-section" aria-labelledby="systems-heading">
    <div class="pc-container">
        <div class="pc-home-section-heading">
            <p class="pc-eyebrow">{{ __('home.systems_eyebrow') }}</p>
            <h2 id="systems-heading" class="pc-section-title">{{ __('home.systems_title') }}</h2>
            <p class="pc-description">{{ __('home.systems_intro') }}</p>
        </div>
        <div class="pc-platform-grid">
            @foreach ($systems as $system)
                <article class="pc-platform-card pc-platform-card--{{ $system['tone'] }}">
                    <span class="pc-platform-icon" aria-hidden="true">
                        <x-icon :name="$system['icon']" class="h-6 w-6" />
                    </span>
                    <h3>{{ __('home.'.$system['key'].'_title') }}</h3>
                    <p>{{ __('home.'.$system['key'].'_description') }}</p>
                    <a class="pc-platform-link" href="{{ route($system['route']) }}">
                        {{ __('home.'.$system['key'].'_action') }}
                        <x-icon name="arrow-up-right" class="h-4 w-4" />
                    </a>
                </article>
            @endforeach
        </div>
    </div>
</section>
