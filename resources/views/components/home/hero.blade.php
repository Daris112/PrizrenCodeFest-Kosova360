<section class="pc-home-hero" aria-labelledby="home-title">
    <div class="pc-container pc-home-hero-grid">
        <div class="pc-home-hero-copy">
            <div class="pc-hero-badge-pill">
                <span class="pc-hero-badge-dot" aria-hidden="true"></span>
                <span>{{ __('home.hero_eyebrow') }}</span>
            </div>
            <h1 id="home-title" class="pc-home-title">{{ __('home.hero_title') }}</h1>
            <p class="pc-home-tagline">{{ __('home.brand_tagline') }}</p>
            <p class="pc-home-hero-description">{{ __('home.hero_description') }}</p>
            <div class="pc-home-hero-actions">
                <x-button :href="route('police.reports.create')" variant="primary" size="lg" class="pc-hero-btn-primary">
                    {{ __('home.report_concern') }}
                    <x-icon name="arrow-up-right" class="h-4 w-4" />
                </x-button>
                <x-button :href="route('community.index')" variant="outline" size="lg" class="pc-hero-btn-outline">
                    {{ __('navigation.community') }}
                </x-button>
            </div>
            <div class="pc-hero-secondary-links">
                <a class="pc-home-volunteer-link" href="{{ route('volunteering.activities') }}">
                    <span>{{ __('home.discover_activities') }}</span>
                    <x-icon name="arrow-up-right" class="h-4 w-4" />
                </a>
                <span class="pc-hero-divider" aria-hidden="true">·</span>
                <p class="pc-home-hero-note">
                    <x-icon name="info" class="h-4 w-4 shrink-0" />
                    <span>{{ __('home.hero_note') }}</span>
                </p>
            </div>
        </div>
        <div class="pc-home-hero-art">
            <div class="pc-hero-showcase">
                <div class="pc-hero-showcase__ring-outer" aria-hidden="true"></div>
                <div class="pc-hero-showcase__ring-inner" aria-hidden="true"></div>
                <div class="pc-hero-showcase__emblem">
                    <img class="pc-home-brand-logo" src="{{ asset('images/golden-kosovo-unity-emblem.webp') }}"
                         alt="{{ __('home.brand_logo_alt') }}"
                         width="640" height="640" fetchpriority="high">
                </div>
                <div class="pc-hero-showcase__card">
                    <div class="pc-hero-showcase__header">
                        <span class="pc-hero-showcase__status-dot"></span>
                        <strong class="pc-hero-showcase__title">Kosova<span class="text-[var(--pc-brand-accent)]">360</span></strong>
                    </div>
                    <p class="pc-hero-showcase__sub">{{ __('home.hero_eyebrow') }}</p>
                    <div class="pc-hero-showcase__stats">
                        <div>
                            <strong>38</strong>
                            <small>{{ __('analytics.total_municipalities') }}</small>
                        </div>
                        <div class="pc-hero-showcase__stat-sep"></div>
                        <div>
                            <strong>100%</strong>
                            <small>{{ __('navigation.dashboard_platform_secure') }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

