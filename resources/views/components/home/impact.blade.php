@php
    $benefits = [
        ['icon' => 'users', 'key' => 'impact_one'],
        ['icon' => 'file-text', 'key' => 'impact_two'],
        ['icon' => 'heart-handshake', 'key' => 'impact_three'],
        ['icon' => 'info', 'key' => 'impact_four'],
    ];
@endphp

<section class="pc-home-section" aria-labelledby="impact-heading">
    <div class="pc-container pc-impact-layout">
        <div class="pc-impact-copy">
            <p class="pc-eyebrow">{{ __('home.impact_eyebrow') }}</p>
            <h2 id="impact-heading" class="pc-section-title">{{ __('home.impact_title') }}</h2>
            <p class="pc-description">{{ __('home.impact_intro') }}</p>
            <p class="pc-impact-note">{{ __('home.impact_note') }}</p>
        </div>
        <ul class="pc-impact-list">
            @foreach ($benefits as $benefit)
                <li>
                    <span class="pc-impact-icon" aria-hidden="true"><x-icon :name="$benefit['icon']" class="h-5 w-5" /></span>
                    <span>{{ __('home.'.$benefit['key']) }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>
