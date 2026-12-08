<x-layouts.app :title="__('community.title')" current="community.index">
    <section class="pc-section">
        <div class="pc-container">
            <div class="pc-community-hero">
                <p class="pc-eyebrow">{{ __('community.eyebrow') }}</p>
                <h1 class="pc-page-title">{{ __('community.title') }}</h1>
                <p class="pc-description">{{ __('community.intro') }}</p>
                @if (auth()->user()?->role === 'citizen')
                    <p class="pc-card pc-community-context" role="status">
                        @if ($citizenMunicipality)
                            <strong>{{ __('community.my_municipality') }}:</strong> {{ $citizenMunicipality->nameFor(app()->getLocale()) }}
                        @else
                            {{ __('community.municipality_required') }} <a href="{{ route('account.complete.edit') }}">{{ __('community.complete_profile') }}</a>
                        @endif
                    </p>
                @endif
                <div class="pc-community-actions">
                    <x-button :href="auth()->check() ? route('community.reports.create') : route('login')" variant="primary">
                        {{ __('community.report_issue') }}
                    </x-button>
                    @auth
                        <x-button :href="route('community.map.index')" variant="outline">{{ __('community.map.open') }}</x-button>
                        <x-button :href="route('community.reports.index')" variant="outline">{{ __('community.reports.mine') }}</x-button>
                        @if (in_array(auth()->user()->role, ['municipal_staff', 'municipal_admin', 'super_admin'], true))
                            <x-button :href="route('community.staff.reports.index')" variant="outline">{{ __('community.staff.title') }}</x-button>
                        @endif
                    @endauth
                    <x-button :href="route('community.directory')" variant="outline">{{ __('community.browse_issues') }}</x-button>
                    <x-button :href="route('community.announcements.index')" variant="secondary">{{ __('community.announcements_link') }}</x-button>
                </div>
            </div>

            <div class="pc-community-stat-grid" aria-label="{{ __('community.statistics.note') }}">
                @foreach ([
                    'approved' => $totals['approved'],
                    'in_progress' => $totals['in_progress'],
                    'resolved' => $totals['resolved'],
                    'municipalities' => $totals['municipalities'],
                ] as $key => $value)
                    <div class="pc-card pc-community-stat">
                        <strong>{{ number_format($value) }}</strong>
                        <span>{{ __('community.statistics.'.$key) }}</span>
                    </div>
                @endforeach
            </div>
            <p class="pc-helper">{{ __('community.statistics.note') }}</p>

            <form method="GET" action="{{ route('community.index') }}" class="pc-community-filters pc-card">
                @unless (auth()->user()?->role === 'citizen')
                <label>
                    <span>{{ __('community.filters.municipality') }}</span>
                    <select name="municipality">
                        <option value="">{{ __('community.filters.all_municipalities') }}</option>
                        @foreach ($municipalities as $municipality)
                            <option value="{{ $municipality->id }}" @selected($selectedMunicipality === $municipality->id)>
                                {{ $municipality->nameFor(app()->getLocale()) }}
                            </option>
                        @endforeach
                    </select>
                </label>
                @endunless
                <label>
                    <span>{{ __('community.filters.category') }}</span>
                    <select name="category">
                        <option value="">{{ __('community.filters.all_categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($selectedCategory === $category->id)>
                                {{ $category->nameFor(app()->getLocale()) }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <div class="pc-community-filter-actions">
                    <x-button type="submit" variant="primary">{{ __('community.filters.apply') }}</x-button>
                    <x-button :href="route('community.index')" variant="outline">{{ __('community.filters.clear') }}</x-button>
                </div>
            </form>

            <div class="pc-community-section-heading">
                <div>
                    <p class="pc-eyebrow">{{ __('community.public.approved') }}</p>
                    <h2 class="pc-section-title">{{ __('community.public.title') }}</h2>
                </div>
                <a class="pc-text-link" href="{{ route('community.directory') }}">{{ __('community.browse_issues') }}</a>
            </div>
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
                                <span>{{ __('community.status.'.$report->status) }}</span>
                                <time datetime="{{ $report->created_at?->toDateString() }}">{{ $report->created_at?->locale(app()->getLocale())->translatedFormat('d M Y') }}</time>
                            </div>
                            <h3><a href="{{ route('community.public-report', $report) }}">{{ $report->display_translations['public_title'] ?? $report->public_title }}</a></h3>
                            <p>{{ \Illuminate\Support\Str::limit($report->display_translations['public_description'] ?? $report->public_description, 150) }}</p>
                            @include('community.partials.public-report-translation', ['report' => $report])
                            <div class="pc-community-card-footer">
                                @if ($report->municipalityRecord)
                                    <a href="{{ route('community.municipality', ['municipality' => $report->municipalityRecord->code]) }}">{{ $report->municipalityRecord->nameFor(app()->getLocale()) }}</a>
                                @endif
                                @if ($report->public_location_description)
                                    <span>{{ $report->public_location_description }}</span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            @if ($announcements->isNotEmpty())
                <div class="pc-community-section-heading">
                    <div>
                        <p class="pc-eyebrow">{{ __('community.announcements_link') }}</p>
                        <h2 class="pc-section-title">{{ __('community.municipality_page.announcements') }}</h2>
                    </div>
                    <a class="pc-text-link" href="{{ route('community.announcements.index') }}">{{ __('community.announcements_link') }}</a>
                </div>
                <div class="pc-community-card-grid">
                    @foreach ($announcements as $announcement)
                        <article class="pc-card pc-community-announcement">
                            <span class="pc-caption">
                                <a href="{{ route('community.municipality', ['municipality' => $announcement->municipality->code]) }}">{{ $announcement->municipality->nameFor(app()->getLocale()) }}</a>
                                · {{ $announcement->published_at->format('M j, Y') }}
                            </span>
                            <h3>{{ $announcement->title }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($announcement->description, 180) }}</p>
                        </article>
                    @endforeach
                </div>
            @endif

            @if (auth()->user()?->role === 'citizen')
                @foreach ([
                    ['title' => __('together.activities.title'), 'items' => $activities, 'route' => 'volunteering.activities.show'],
                    ['title' => __('together.campaigns.title'), 'items' => $campaigns, 'route' => 'volunteering.campaigns.show'],
                    ['title' => __('together.projects.title'), 'items' => $projects, 'route' => 'projects.show'],
                ] as $section)
                    <div class="pc-community-section-heading"><h2 class="pc-section-title">{{ $section['title'] }}</h2></div>
                    <div class="pc-community-card-grid">
                        @forelse ($section['items'] as $item)
                            <article class="pc-card pc-community-issue-card">
                                <p class="pc-caption">{{ $item->municipality?->nameFor(app()->getLocale()) ?? __('together.nationwide') }}</p>
                                <h3><a href="{{ route($section['route'], $item) }}">{{ $item->title }}</a></h3>
                                @if ($item instanceof \App\Models\VolunteerActivity)
                                    <p>{{ $item->starts_at->translatedFormat('M j, Y · H:i') }}</p>
                                @elseif ($item instanceof \App\Models\CommunityCampaign)
                                    <p>{{ $item->starts_on->translatedFormat('M j, Y') }}</p>
                                @else
                                    <p>{{ \Illuminate\Support\Str::limit($item->description, 150) }}</p>
                                @endif
                            </article>
                        @empty
                            <p class="pc-helper">{{ __('community.local_content_empty') }}</p>
                        @endforelse
                    </div>
                @endforeach
            @endif
        </div>
    </section>
</x-layouts.app>
