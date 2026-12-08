@php
    $commitments = [
        ['icon' => 'lock', 'title' => 'trust_privacy', 'text' => 'trust_privacy_text'],
        ['icon' => 'shield', 'title' => 'trust_access', 'text' => 'trust_access_text'],
        ['icon' => 'file-text', 'title' => 'trust_updates', 'text' => 'trust_updates_text'],
    ];
@endphp

<section class="pc-home-section pc-home-trust" aria-labelledby="trust-heading">
    <div class="pc-container">
        <div class="pc-home-section-heading">
            <p class="pc-eyebrow">{{ __('home.trust_eyebrow') }}</p>
            <h2 id="trust-heading" class="pc-section-title">{{ __('home.trust_title') }}</h2>
            <p class="pc-description">{{ __('home.trust_intro') }}</p>
        </div>
        <div class="pc-trust-grid">
            @foreach ($commitments as $commitment)
                <article class="pc-trust-item">
                    <span class="pc-trust-icon" aria-hidden="true"><x-icon :name="$commitment['icon']" class="h-5 w-5" /></span>
                    <div>
                        <h3>{{ __('home.'.$commitment['title']) }}</h3>
                        <p>{{ __('home.'.$commitment['text']) }}</p>
                    </div>
                </article>
            @endforeach
        </div>
        <x-alert type="warning" :title="__('home.trust_note_title')" class="pc-emergency-alert">
            {{ __('home.emergency_notice') }}
        </x-alert>
    </div>
</section>
