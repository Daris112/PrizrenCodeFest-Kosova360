<section class="pc-home-section pc-municipality-explorer" aria-labelledby="map-heading">
    <div class="pc-container">
        <div class="pc-municipality-panel">
            <div class="pc-municipality-intro">
                <p class="pc-eyebrow">{{ __('home.map_eyebrow') }}</p>
                <h2 id="map-heading" class="pc-section-title">{{ __('home.map_title') }}</h2>
                <p class="pc-description">{{ __('home.map_description') }}</p>
                <a class="pc-btn pc-btn--primary" href="{{ route('smart.index') }}">
                    {{ __('home.open_map') }} <x-icon name="arrow-up-right" class="h-4 w-4" />
                </a>
                <div class="pc-municipality-count"><strong>{{ $municipalities->count() }}</strong><span>{{ __('home.map_count_label') }}</span></div>
            </div>
            <div class="pc-municipality-directory">
                <label class="pc-municipality-search-label" for="municipality-search">{{ __('home.map_search_label') }}</label>
                <div class="pc-municipality-search">
                    <x-icon name="search" class="h-5 w-5" />
                    <input id="municipality-search" type="search" data-municipality-search placeholder="{{ __('home.map_search_placeholder') }}" autocomplete="off">
                </div>
                <ul class="pc-municipality-list" data-municipality-list>
                    @foreach ($municipalities as $municipality)
                        <li data-municipality-item data-name="{{ mb_strtolower($municipality->nameFor(app()->getLocale())) }}">
                            <a href="{{ route('community.municipality', ['municipality' => $municipality->code]) }}">
                                <span class="pc-municipality-pin"><x-icon name="map-pin" class="h-4 w-4" /></span>
                                <span>{{ $municipality->nameFor(app()->getLocale()) }}</span>
                                <x-icon name="arrow-up-right" class="pc-municipality-arrow h-4 w-4" />
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="pc-municipality-empty" data-municipality-empty hidden>{{ __('home.map_no_results') }}</p>
            </div>
        </div>
    </div>
</section>
