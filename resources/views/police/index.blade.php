<x-layouts.app :title="__('police.title')" :description="__('police.landing.description')" current="police.index">
    <section class="pc-police-hero">
        <div class="pc-container pc-police-hero__inner">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('police.title')],
            ]" />
            <div class="pc-police-hero__feature">
                <div class="pc-police-hero__copy">
                <p class="pc-eyebrow">{{ __('police.landing.eyebrow') }}</p>
                <h1 class="pc-page-title">{{ __('police.title') }}</h1>
                <p class="pc-description">{{ __('police.landing.description') }}</p>
                <div class="pc-home-hero-actions">
                    <x-button :href="route('police.reports.create')" variant="primary">
                        <x-icon name="clipboard-list" class="h-4 w-4" />
                        {{ __('police.landing.submit_cta') }}
                    </x-button>
                    <x-button :href="route('police.reports.track')" variant="outline">
                        {{ __('police.landing.track_cta') }}
                    </x-button>
                </div>
                </div>
                <div class="pc-police-crest-card" aria-label="Kosova360 platform information">
                    <img src="{{ asset('images/police-connect-official-logo-transparent.png') }}" alt="Kosovo Police crest" width="112" height="112" class="pc-police-report-logo" decoding="async" />
                    <span>Kosova360</span>
                    <small>KOSOVO · DIGITAL SERVICES</small>
                </div>
            </div>
        </div>
    </section>

    <section class="pc-section">
        <div class="pc-container">
            <div class="pc-section-heading">
                <div>
                    <p class="pc-eyebrow">{{ __('police.landing.services_eyebrow') }}</p>
                    <h2 class="pc-section-title">{{ __('police.landing.services_title') }}</h2>
                </div>
            </div>
            <div class="pc-police-service-grid">
                @foreach ([
                    ['icon' => 'clipboard-list', 'title' => __('police.landing.card_submit_title'), 'description' => __('police.landing.card_submit_description'), 'href' => route('police.reports.create'), 'action' => __('police.landing.card_submit_action')],
                    ['icon' => 'search', 'title' => __('police.landing.card_track_title'), 'description' => __('police.landing.card_track_description'), 'href' => route('police.reports.track'), 'action' => __('police.landing.card_track_action')],
                    ['icon' => 'shield', 'title' => __('police.landing.card_safety_title'), 'description' => __('police.landing.card_safety_description'), 'href' => route('police.safety'), 'action' => __('police.landing.card_read_action')],
                    ['icon' => 'info', 'title' => __('police.landing.card_faq_title'), 'description' => __('police.landing.card_faq_description'), 'href' => route('police.safety').'#faq', 'action' => __('police.landing.card_read_action')],
                    ['icon' => 'alert-triangle', 'title' => __('police.landing.card_suspicious_title'), 'description' => __('police.landing.card_suspicious_description'), 'href' => route('police.reports.create', ['category' => 'suspicious_activity']), 'action' => __('police.landing.card_submit_action')],
                    ['icon' => 'globe', 'title' => __('police.landing.card_resources_title'), 'description' => __('police.landing.card_resources_description'), 'href' => route('police.resources'), 'action' => __('police.landing.card_read_action')],
                ] as $service)
                    <article class="pc-police-service">
                        <span class="pc-police-service__icon"><x-icon :name="$service['icon']" class="h-5 w-5" /></span>
                        <h3>{{ $service['title'] }}</h3>
                        <p>{{ $service['description'] }}</p>
                        <a class="pc-police-service__link" href="{{ $service['href'] }}">
                            {{ $service['action'] }} <x-icon name="arrow-up-right" class="h-4 w-4" />
                        </a>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="pc-section pc-police-warning-section">
        <div class="pc-container">
            <x-alert type="danger" :title="__('police.emergency.title')">
                {{ __('police.emergency.message') }}
            </x-alert>
        </div>
    </section>
</x-layouts.app>
