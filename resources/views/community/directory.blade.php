<x-layouts.app :title="__('community.public.title')" current="community.index">
    <section class="pc-section">
        <div class="pc-container">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('community.title'), 'href' => route('community.index')],
                ['label' => __('community.public.title')],
            ]" />
            <h1 class="pc-page-title">{{ __('community.public.title') }}</h1>
            <p class="pc-description">{{ __('community.public.privacy') }}</p>
            @if (auth()->user()?->role === 'citizen')
                <p class="pc-card pc-community-context" role="status">
                    @if ($citizenMunicipality)
                        <strong>{{ __('community.my_municipality') }}:</strong> {{ $citizenMunicipality->nameFor(app()->getLocale()) }}
                    @else
                        {{ __('community.municipality_required') }} <a href="{{ route('account.complete.edit') }}">{{ __('community.complete_profile') }}</a>
                    @endif
                </p>
            @endif
            <form method="GET" class="pc-community-filters pc-card">
                <label><span>{{ __('search.query_label') }}</span><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"></label>
                @unless (auth()->user()?->role === 'citizen')
                <label><span>{{ __('community.filters.municipality') }}</span>
                    <select name="municipality">
                        <option value="">{{ __('community.filters.all_municipalities') }}</option>
                        @foreach ($municipalities as $municipality)
                            <option value="{{ $municipality->id }}" @selected((int) request('municipality') === $municipality->id)>{{ $municipality->nameFor(app()->getLocale()) }}</option>
                        @endforeach
                    </select>
                </label>
                @endunless
                <label><span>{{ __('community.filters.category') }}</span>
                    <select name="category">
                        <option value="">{{ __('community.filters.all_categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->nameFor(app()->getLocale()) }}</option>
                        @endforeach
                    </select>
                </label>
                <label><span>{{ __('community.form.locality') }}</span><input type="search" name="locality" value="{{ $filters['locality'] ?? '' }}" maxlength="100"></label>
                <label><span>{{ __('search.status') }}</span>
                    <select name="status"><option value="">{{ __('search.all') }}</option>
                        @foreach (\App\Models\PoliceReport::COMMUNITY_STATUSES as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('community.status.'.$status) }}</option>
                        @endforeach
                    </select>
                </label>
                <label><span>{{ __('search.from') }}</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
                <label><span>{{ __('search.to') }}</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
                <label><span>{{ __('search.sort') }}</span>
                    <select name="sort"><option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('search.newest') }}</option><option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>{{ __('search.oldest') }}</option></select>
                </label>
                <x-button type="submit" variant="primary">{{ __('community.filters.apply') }}</x-button>
                <x-button :href="route('community.directory')" variant="outline">{{ __('community.filters.clear') }}</x-button>
            </form>
            @if ($reports->isEmpty())
                <x-empty-state :title="__('community.public.empty')" :description="__('community.public.privacy')" />
            @else
                <div class="pc-community-card-grid">
                    @foreach ($reports as $report)
                        <article class="pc-card pc-community-issue-card">
                            <div class="pc-community-issue-meta">
                                <x-status-badge status="approved">{{ __('community.public.approved') }}</x-status-badge>
                                @if ($report->communityCategory)
                                    <span>{{ $report->communityCategory->nameFor(app()->getLocale()) }}</span>
                                @endif
                                <time datetime="{{ $report->created_at?->toDateString() }}">{{ $report->created_at?->locale(app()->getLocale())->translatedFormat('d M Y') }}</time>
                            </div>
                            <h2><a href="{{ route('community.public-report', $report) }}">{{ $report->display_translations['public_title'] ?? $report->public_title }}</a></h2>
                            <p>{{ \Illuminate\Support\Str::limit($report->display_translations['public_description'] ?? $report->public_description, 220) }}</p>
                            @include('community.partials.public-report-translation', ['report' => $report])
                            <div class="pc-community-card-footer">
                                @if ($report->municipalityRecord)
                                    <a href="{{ route('community.municipality', ['municipality' => $report->municipalityRecord->code]) }}">{{ $report->municipalityRecord->nameFor(app()->getLocale()) }}</a>
                                @endif
                                <span>{{ $report->locality?->name }}</span>
                                <span>{{ __('community.status.'.$report->status) }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="mt-6">{{ $reports->links() }}</div>
            @endif
        </div>
    </section>
</x-layouts.app>
