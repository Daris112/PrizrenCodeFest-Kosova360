<x-layouts.app :title="__('community.map.title')" current="community.map.index">
    <section class="pc-page pc-community-map-page">
        <div class="pc-container">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('community.title'), 'href' => route('community.index')],
                ['label' => __('community.map.title')],
            ]" />

            <header class="pc-community-map-heading">
                <div>
                    <p class="pc-eyebrow">{{ __('community.map.eyebrow') }}</p>
                    <h1 class="pc-page-title">{{ __('community.map.title') }}</h1>
                    <p class="pc-description">{{ __('community.map.intro') }}</p>
                </div>
                @if ($municipality)
                    <div class="pc-community-map-location">
                        <x-icon name="map-pin" class="h-5 w-5" />
                        <span>{{ $municipality->nameFor(app()->getLocale()) }}</span>
                    </div>
                @endif
            </header>

            @if ($isSuperAdmin)
                <form method="GET" action="{{ route('community.map.index') }}" class="pc-community-map-super-filter pc-card">
                    <label class="pc-field">
                        <span class="pc-label">{{ __('community.map.select_municipality') }}</span>
                        <select class="pc-input" name="municipality_id" required>
                            <option value="">{{ __('community.map.choose_municipality') }}</option>
                            @foreach ($municipalities as $option)
                                <option value="{{ $option->id }}" @selected($municipality?->id === $option->id)>{{ $option->nameFor(app()->getLocale()) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <x-button type="submit" variant="primary">{{ __('community.map.show_map') }}</x-button>
                </form>
            @endif

            @if ($needsMunicipality)
                <div class="pc-community-map-notice" role="status">
                    <x-icon name="map-pin" class="h-6 w-6" />
                    <div>
                        <h2>{{ __('community.map.assignment_title') }}</h2>
                        <p>{{ __('community.map.assignment_required') }}</p>
                        <a class="pc-btn pc-btn--primary" href="{{ route('account.complete.edit') }}">{{ __('community.complete_profile') }}</a>
                    </div>
                </div>
            @elseif ($isSuperAdmin && ! $municipality)
                <div class="pc-community-map-notice" role="status">
                    <x-icon name="map" class="h-6 w-6" />
                    <div><h2>{{ __('community.map.choose_municipality') }}</h2><p>{{ __('community.map.admin_scope') }}</p></div>
                </div>
            @elseif (! $mapCenter)
                <div class="pc-community-map-notice" role="status">
                    <x-icon name="map" class="h-6 w-6" />
                    <div><h2>{{ __('community.map.center_unavailable') }}</h2><p>{{ __('community.map.center_unavailable_help') }}</p></div>
                </div>
            @else
                <div class="pc-community-map-toolbar">
                    <label class="pc-field pc-community-map-filter">
                        <span class="pc-label">{{ __('community.map.category_filter') }}</span>
                        <select id="community-map-category" class="pc-input" data-community-map-category>
                            <option value="">{{ __('community.map.all_categories') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->nameFor(app()->getLocale()) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="pc-community-map-actions">
                        <button class="pc-btn pc-btn--outline" type="button" data-map-reset><x-icon name="map-pin" class="h-4 w-4" />{{ __('community.map.reset_view') }}</button>
                        <button class="pc-btn pc-btn--outline" type="button" data-map-fullscreen><x-icon name="expand" class="h-4 w-4" />{{ __('community.map.fullscreen') }}</button>
                    </div>
                </div>

                <ul class="pc-community-map-legend" aria-label="{{ __('community.map.legend') }}">
                    @foreach ($categories as $category)
                        <li><span class="pc-map-category-icon pc-map-category-icon--{{ \Illuminate\Support\Str::slug($category->slug) }}"><x-icon :name="match (true) {
                            str_contains($category->slug, 'road') => 'road',
                            str_contains($category->slug, 'streetlight') => 'lightbulb',
                            str_contains($category->slug, 'water') || str_contains($category->slug, 'sewage') => 'drop',
                            str_contains($category->slug, 'waste') || str_contains($category->slug, 'environment') => 'leaf',
                            str_contains($category->slug, 'park') || str_contains($category->slug, 'infrastructure') => 'building',
                            default => 'map-pin',
                        }" class="h-4 w-4" /></span>{{ $category->nameFor(app()->getLocale()) }}</li>
                    @endforeach
                </ul>

                <div class="pc-community-map-shell" data-community-map-shell>
                    <div id="community-problem-map" class="pc-community-problem-map"
                         role="application" aria-label="{{ __('community.map.map_label') }}"
                         data-api-url="{{ route('community.map.data') }}"
                         data-municipality-id="{{ $isSuperAdmin ? $municipality->id : '' }}"
                         data-center-lat="{{ $mapCenter[0] }}" data-center-lng="{{ $mapCenter[1] }}"
                         data-loading="{{ __('community.map.loading') }}"
                         data-load-error="{{ __('community.map.load_error') }}"
                         data-tile-error="{{ __('community.map.tile_error') }}"
                         data-retry="{{ __('community.map.retry') }}"
                         data-no-location="{{ __('community.map.no_location') }}"
                         data-cluster-count="{{ __('community.map.cluster_count') }}"
                         data-cluster-hint="{{ __('community.map.cluster_hint') }}"
                         data-selected="{{ __('community.map.selected') }}"
                         data-status-label="{{ __('community.map.status') }}"
                         data-category-label="{{ __('community.map.category') }}"
                         data-locality-label="{{ __('community.map.locality') }}"
                         data-published-label="{{ __('community.map.published') }}"
                         data-view-report="{{ __('community.map.view_report') }}"
                         data-empty-title="{{ __('community.map.empty_title') }}"
                         data-empty-description="{{ __('community.map.empty_description') }}"
                         data-truncated="{{ __('community.map.truncated') }}"
                         data-issue-count-one="{{ __('community_ui.issue_count_one') }}"
                         data-issue-count-many="{{ __('community_ui.issue_count_many') }}"
                         data-zoom-in="{{ __('community_ui.zoom_in') }}"
                         data-zoom-out="{{ __('community_ui.zoom_out') }}">
                        <div class="pc-community-map-loading" data-map-loading role="status">
                            <span class="pc-map-spinner" aria-hidden="true"></span>
                            <span data-map-loading-text>{{ __('community.map.loading') }}</span>
                        </div>
                    </div>
                    <aside class="pc-community-map-preview" data-map-preview aria-live="polite" aria-label="{{ __('community.map.preview') }}">
                        <button type="button" class="pc-community-map-preview-close" data-map-preview-close aria-label="{{ __('community.map.close_preview') }}"><x-icon name="x" /></button>
                        <div class="pc-community-map-preview-empty" data-map-preview-empty>
                            <span><x-icon name="map-pin" class="h-6 w-6" /></span>
                            <h2>{{ __('community.map.empty_title') }}</h2>
                            <p>{{ __('community.map.empty_description') }}</p>
                        </div>
                        <div class="pc-community-map-preview-content" data-map-preview-content hidden></div>
                    </aside>
                </div>
                <p class="pc-community-map-tile-warning" data-map-tile-warning role="status" hidden>{{ __('community.map.tile_error') }}</p>
                <p class="pc-community-map-attribution">{{ __('community.map.privacy_note') }} <span>{{ __('community.map.center_credit') }}</span></p>
                <p class="pc-community-map-result" data-map-result role="status" aria-live="polite"></p>
            @endif
        </div>
    </section>

</x-layouts.app>
