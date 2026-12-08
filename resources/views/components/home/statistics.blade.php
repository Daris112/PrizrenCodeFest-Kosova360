@php
    $statistics = [
        ['value' => $platformStats['citizens'], 'key' => 'stat_citizens', 'icon' => 'users'],
        ['value' => $platformStats['municipalities'], 'key' => 'stat_municipalities', 'icon' => 'map-pin'],
        ['value' => $platformStats['activities'], 'key' => 'stat_activities', 'icon' => 'heart-handshake'],
        ['value' => $platformStats['projects'], 'key' => 'stat_projects', 'icon' => 'building'],
    ];
@endphp

<section class="pc-home-section" aria-labelledby="statistics-heading">
    <div class="pc-container pc-statistics-panel">
        <div class="pc-statistics-heading">
            <p class="pc-eyebrow">{{ __('home.stats_eyebrow') }}</p>
            <h2 id="statistics-heading" class="pc-section-title">{{ __('home.stats_title') }}</h2>
            <p class="pc-description">{{ __('home.stats_intro') }}</p>
            <span class="pc-statistics-live"><span aria-hidden="true"></span>{{ __('home.stats_live_label') }}</span>
        </div>
        <dl class="pc-statistics-grid">
            @foreach ($statistics as $statistic)
                <div class="pc-statistic">
                    <dt><x-icon :name="$statistic['icon']" class="h-5 w-5" /> {{ __('home.'.$statistic['key']) }}</dt>
                    <dd data-count-to="{{ $statistic['value'] }}">{{ number_format($statistic['value']) }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>
