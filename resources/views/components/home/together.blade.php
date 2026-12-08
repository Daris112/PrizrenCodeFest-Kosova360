<section class="pc-home-section" aria-labelledby="together-heading">
    <div class="pc-container">
        <div class="pc-together-panel">
            <div class="pc-together-content">
                <x-system-badge system="together">{{ __('home.together_eyebrow') }}</x-system-badge>
                <h2 id="together-heading">{{ __('home.together_heading') }}</h2>
                <p>{{ __('home.together_description') }}</p>
                <div class="pc-home-hero-actions">
                    <x-button :href="route('volunteering.activities')" variant="community" size="lg">
                        {{ __('home.discover_activities') }}
                        <x-icon name="arrow-up-right" class="h-4 w-4" />
                    </x-button>
                    <x-button :href="route('projects.index')" variant="outline" size="lg">
                        {{ __('home.propose_project') }}
                    </x-button>
                </div>
                <p class="pc-together-safety">
                    <x-icon name="shield" class="h-5 w-5" />
                    <span>{{ __('home.together_safety') }}</span>
                </p>
            </div>
            <div class="pc-together-art" aria-hidden="true">
                <span class="pc-together-orbit pc-together-orbit--one"></span>
                <span class="pc-together-orbit pc-together-orbit--two"></span>
                <span class="pc-together-art-icon"><x-icon name="heart-handshake" class="h-16 w-16" /></span>
                <span class="pc-together-chip pc-together-chip--one"><x-icon name="users" class="h-4 w-4" /> <span>{{ __('home.community_label') }}</span></span>
                <span class="pc-together-chip pc-together-chip--two"><x-icon name="map-pin" class="h-4 w-4" /> <span>{{ __('home.local_label') }}</span></span>
            </div>
        </div>
    </div>
</section>
