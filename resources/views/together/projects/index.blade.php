<x-layouts.app :title="__('together.projects.title')" current="volunteering.index">
    <section class="pc-section pc-project-proposals-page"><div class="pc-container">
        <p class="pc-eyebrow">{{ __('together.title') }}</p><h1 class="pc-page-title">{{ __('together.projects.title') }}</h1>
        <p class="pc-description">{{ __('together.projects.intro') }}</p>
        @if (auth()->user()?->role === 'citizen')
            <p class="pc-card pc-community-context" role="status">@if ($citizenMunicipality)<strong>{{ __('community.my_municipality') }}:</strong> {{ $citizenMunicipality->nameFor(app()->getLocale()) }}@else{{ __('community.municipality_required') }} <a href="{{ route('account.complete.edit') }}">{{ __('community.complete_profile') }}</a>@endif</p>
        @endif
        <div class="pc-card pc-community-tool-form"><strong>{{ __('together.projects.not_endorsed') }}</strong></div>
        <div class="pc-community-actions"><x-button :href="route('projects.create')" variant="community">{{ __('together.projects.propose') }}</x-button></div>
        <form method="GET" action="{{ route('projects.index') }}" class="pc-community-filters pc-card">
            <label><span>{{ __('search.query_label') }}</span><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"></label>
            @unless (auth()->user()?->role === 'citizen')
            <label><span>{{ __('together.projects.municipality') }}</span><select name="municipality">
                <option value="">{{ __('together.activities.all_municipalities') }}</option>
                @foreach ($municipalities as $municipality)
                    <option value="{{ $municipality->id }}" @selected(($filters['municipality'] ?? null) == $municipality->id)>{{ $municipality->nameFor(app()->getLocale()) }}</option>
                @endforeach
            </select></label>
            @endunless
            <label><span>{{ __('together.projects.category') }}</span><input type="search" name="category" value="{{ $filters['category'] ?? '' }}" maxlength="48"></label>
            <label><span>{{ __('together.projects.status') }}</span>
                <select name="status"><option value="">{{ __('search.all') }}</option>
                    @foreach (['approved', 'in_progress', 'completed'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                    @endforeach
                </select>
            </label>
            <label><span>{{ __('search.sort') }}</span>
                <select name="sort"><option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('search.newest') }}</option><option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>{{ __('search.oldest') }}</option></select>
            </label>
            <div class="pc-community-filter-actions">
                <x-button type="submit">{{ __('together.activities.apply') }}</x-button>
                <x-button :href="route('projects.index')" variant="outline">{{ __('search.clear') }}</x-button>
            </div>
        </form>

        @if ($projects->isEmpty())
            <x-empty-state :title="__('together.projects.empty')" :description="__('together.projects.intro')" />
        @else
            <div class="pc-community-card-grid">
                @foreach ($projects as $proposal)
                    <article class="pc-card pc-community-issue-card">
                        <div class="pc-community-issue-meta">
                            <x-status-badge :status="$proposal->status">{{ \Illuminate\Support\Str::headline($proposal->status) }}</x-status-badge>
                            <span>{{ $proposal->municipality->nameFor(app()->getLocale()) }}</span>
                        </div>
                        <h2><a href="{{ route('projects.show', $proposal) }}">{{ $proposal->title }}</a></h2>
                        <p>{{ \Illuminate\Support\Str::limit($proposal->description, 180) }}</p>
                        <div class="pc-community-card-footer">
                            <span>{{ $proposal->supporters_count }} {{ __('together.projects.supports') }}</span>
                            <span>{{ $proposal->created_at->translatedFormat('M j, Y') }}</span>
                        </div>
                        <a class="pc-text-link" href="{{ route('projects.show', $proposal) }}">{{ __('together.activities.view') }}</a>
                    </article>
                @endforeach
            </div>
            <div class="pc-pagination">{{ $projects->links() }}</div>
        @endif
    </div></section>
</x-layouts.app>
