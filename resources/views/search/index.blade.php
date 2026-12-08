<x-layouts.app :title="__('search.title')">
    <section class="pc-section">
        <div class="pc-container pc-search-page">
            <p class="pc-eyebrow">{{ __('search.eyebrow') }}</p>
            <h1 class="pc-page-title">{{ __('search.title') }}</h1>
            <p class="pc-description">{{ __('search.description') }}</p>

            <form method="GET" action="{{ route('search.index') }}" class="pc-card pc-search-form" role="search">
                <label for="global-search">{{ __('search.query_label') }}</label>
                <div class="pc-search-input-wrap">
                    <input id="global-search" name="q" type="search" value="{{ $term }}"
                           minlength="2" maxlength="100" autocomplete="off"
                           placeholder="{{ __('search.placeholder') }}"
                           data-search-suggestions="{{ route('search.suggestions') }}"
                           aria-controls="search-suggestions" aria-describedby="search-suggestion-status"
                           aria-autocomplete="list" aria-expanded="false">
                    <button class="pc-btn pc-btn--primary" type="submit">{{ __('search.submit') }}</button>
                    <div id="search-suggestions" class="pc-search-suggestions" role="listbox" hidden></div>
                </div>
                <p id="search-suggestion-status" class="pc-caption" role="status" aria-live="polite"
                   data-search-status data-loading-message="{{ __('search.loading') }}"
                   data-empty-message="{{ __('search.no_suggestions') }}"
                   data-error-message="{{ __('search.suggestions_error') }}"></p>
                <label for="search-type">{{ __('search.type_label') }}</label>
                <select id="search-type" name="type">
                    @foreach (['all', 'reports', 'activities', 'projects', 'announcements', 'municipalities'] as $option)
                        <option value="{{ $option }}" @selected($type === $option)>{{ __('search.types.'.$option) }}</option>
                    @endforeach
                </select>
                @if ($term !== '')
                    <a class="pc-text-link" href="{{ route('search.index') }}">{{ __('search.clear') }}</a>
                @endif
            </form>

            @if (mb_strlen($term) >= 2)
                <div class="pc-search-results" aria-live="polite">
                    <h2>{{ __('search.results_for', ['term' => $term]) }}</h2>
                    @if ($results->isEmpty())
                        <x-empty-state :title="__('search.no_results')" :description="__('search.try_another')" />
                    @else
                        <div class="pc-search-result-list">
                            @foreach ($results as $result)
                                <article class="pc-card pc-search-result">
                                    <span class="pc-caption">{{ $result['category'] }}</span>
                                    <h3><a href="{{ $result['url'] }}">{{ $result['title'] }}</a></h3>
                                    <p>{{ $result['description'] }}</p>
                                    <a class="pc-text-link" href="{{ $result['url'] }}">{{ __('search.open_result') }}</a>
                                </article>
                            @endforeach
                        </div>
                        @if ($paginator)
                            <div class="pc-pagination">{{ $paginator->links() }}</div>
                        @else
                            <p class="pc-caption">{{ __('search.refine_for_pages') }}</p>
                        @endif
                    @endif
                </div>
            @endif
        </div>
    </section>
</x-layouts.app>
