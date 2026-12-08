<x-layouts.app :title="__('my_activity.title')" current="activity.index">
    <section class="pc-page">
        <div class="pc-container pc-stack">
            <header class="pc-page-heading">
                <p class="pc-eyebrow">{{ __('my_activity.eyebrow') }}</p>
                <h1 class="pc-page-title">{{ __('my_activity.title') }}</h1>
                <p class="pc-description">{{ __('my_activity.description') }}</p>
            </header>

            <nav class="pc-card pc-card--padding-md pc-activity-links" aria-label="{{ __('my_activity.sections') }}">
                <a class="pc-btn pc-btn--outline" href="#my-police-reports">{{ __('my_activity.police_reports') }}</a>
                <a class="pc-btn pc-btn--outline" href="#my-community-reports">{{ __('my_activity.community_reports') }}</a>
                <a class="pc-btn pc-btn--outline" href="#my-projects">{{ __('my_activity.projects') }}</a>
                <a class="pc-btn pc-btn--outline" href="#my-volunteering">{{ __('my_activity.volunteer_activities') }}</a>
                <a class="pc-btn pc-btn--outline" href="#my-account">{{ __('my_activity.account') }}</a>
            </nav>

            <section id="my-police-reports" class="pc-card pc-card--padding-lg pc-stack">
                <div><p class="pc-eyebrow">{{ __('my_activity.police_private') }}</p><h2 class="pc-section-title">{{ __('my_activity.police_reports') }}</h2></div>
                @forelse ($policeReports as $report)
                    <article class="pc-activity-item">
                        <div><h3><a href="{{ route('police.reports.show', $report) }}">{{ __('my_activity.police_report', ['reference' => $report->reference]) }}</a></h3><p>{{ $report->created_at->translatedFormat('M j, Y') }}</p></div>
                        <x-status-badge :status="$report->status">{{ __('my_activity.status.'.$report->status) }}</x-status-badge>
                    </article>
                @empty
                    <p class="pc-description">{{ __('my_activity.no_police_reports') }}</p>
                @endforelse
                <a class="pc-text-link" href="{{ route('police.reports.index') }}">{{ __('my_activity.all_police_reports') }}</a>
            </section>

            <section id="my-community-reports" class="pc-card pc-card--padding-lg pc-stack">
                <div><p class="pc-eyebrow">{{ __('my_activity.community_private') }}</p><h2 class="pc-section-title">{{ __('my_activity.community_reports') }}</h2></div>
                @forelse ($communityReports as $report)
                    <article class="pc-activity-item">
                        <div><h3><a href="{{ route('community.reports.show', $report) }}">{{ $report->display_title }}</a></h3><p>{{ $report->reference }} · {{ $report->communityCategory?->nameFor(app()->getLocale()) }} · {{ $report->municipalityDisplayNameFor(app()->getLocale()) }} · {{ $report->created_at->translatedFormat('M j, Y') }}</p>
                            @if ($report->translation_available)<span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-800">{{ __('language_intelligence.translated') }} · {{ strtoupper(app()->getLocale()) }}</span><details class="text-xs"><summary class="w-fit cursor-pointer font-semibold text-[var(--pc-brand-primary)] underline">{{ __('language_intelligence.view_original') }}</summary><p class="mt-1">{{ $report->title }}</p></details>@if ($report->translation_awaiting_review)<span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs text-amber-800">{{ __('language_intelligence.awaiting_review') }}</span>@endif @elseif ($report->translation_processing)<span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="status">{{ __('language_intelligence.processing') }}</span>@else<span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600">{{ __('my_activity.original_not_translated') }}</span>@endif
                        </div>
                        <x-status-badge :status="$report->status">{{ __('my_activity.status.'.$report->status) }}</x-status-badge>
                    </article>
                @empty
                    <p class="pc-description">{{ __('my_activity.no_community_reports') }}</p>
                @endforelse
                <a class="pc-text-link" href="{{ route('community.reports.index') }}">{{ __('my_activity.all_community_reports') }}</a>
            </section>

            <section id="my-projects" class="pc-card pc-card--padding-lg pc-stack">
                <div><p class="pc-eyebrow">{{ __('my_activity.project_review') }}</p><h2 class="pc-section-title">{{ __('my_activity.projects') }}</h2></div>
                @forelse ($projects as $project)
                    <article class="pc-activity-item">
                        <div><h3><a href="{{ route('projects.show', $project) }}">{{ $project->title }}</a></h3><p>{{ \Illuminate\Support\Str::limit(strip_tags($project->description), 180) }}</p><p>{{ $project->municipality?->nameFor(app()->getLocale()) }} · {{ $project->created_at->translatedFormat('M j, Y') }}</p>
                            @if ($project->statusHistory->isNotEmpty())<p><span class="font-semibold">{{ __('my_activity.original_content') }}:</span> {{ $project->statusHistory->first()->public_message }}</p>@endif
                        </div><x-status-badge :status="$project->status">{{ __('my_activity.status.'.$project->status) }}</x-status-badge>
                    </article>
                @empty
                    <p class="pc-description">{{ __('my_activity.no_projects') }}</p>
                @endforelse
                <a class="pc-text-link" href="{{ route('projects.index') }}">{{ __('my_activity.explore_projects') }}</a>
            </section>

            <section id="my-volunteering" class="pc-card pc-card--padding-lg pc-stack">
                <div><p class="pc-eyebrow">{{ __('my_activity.volunteering_intro') }}</p><h2 class="pc-section-title">{{ __('my_activity.volunteer_activities') }}</h2></div>
                @forelse ($registrations as $registration)
                    @if ($registration->activity)
                        <article class="pc-activity-item">
                            <div><h3><a href="{{ route('volunteering.activities.show', $registration->activity) }}">{{ $registration->activity->title }}</a></h3><p>{{ $registration->activity->starts_at?->translatedFormat('M j, Y · H:i') }} · {{ $registration->activity->location }} · {{ $registration->activity->municipality?->nameFor(app()->getLocale()) }}</p>
                                @if ($registration->attendance?->is_verified)<p>{{ __('my_activity.verified_hours', ['hours' => number_format($registration->attendance->verified_minutes / 60, 1)]) }}</p>@endif
                            </div><x-status-badge :status="$registration->status">{{ __('my_activity.status.'.$registration->status) }}@if($registration->attendance?->attended) · {{ __('my_activity.participated') }} @endif</x-status-badge>
                        </article>
                    @endif
                @empty
                    <p class="pc-description">{{ __('my_activity.no_activities') }}</p>
                @endforelse
                <a class="pc-text-link" href="{{ route('volunteering.activities') }}">{{ __('my_activity.find_activities') }}</a>
            </section>

            @if ($civicImpact)
                <section class="pc-civic-dashboard" aria-labelledby="my-civic-impact-title">
                    <header class="pc-civic-dashboard__header">
                        <div class="pc-civic-dashboard__intro">
                            <p class="pc-civic-dashboard__eyebrow">{{ __('my_activity.civic_brand') }}</p>
                            <h2 id="my-civic-impact-title">{{ __('my_activity.civic_title') }}</h2>
                            <p>{{ __('my_activity.civic_description') }}</p>
                        </div>
                        <a href="{{ route('civic-rewards.impact') }}" class="pc-civic-dashboard__action">{{ __('my_activity.open_civic') }}</a>
                    </header>
                    <div class="pc-civic-dashboard__overview">
                        <div class="pc-civic-dashboard__balance">
                            <p class="pc-civic-dashboard__label">{{ __('my_activity.available_points') }}</p>
                            <p class="pc-civic-dashboard__points">{{ number_format($civicImpact['balance']) }} <span>{{ __('my_activity.points') }}</span></p>
                            <p class="pc-civic-dashboard__level">{{ $civicImpact['level']?->name ?? __('my_activity.community_starter') }}</p>
                            @if ($civicImpact['nextLevel'])
                                <p class="pc-civic-dashboard__hint">{{ __('my_activity.points_to_level', ['points' => number_format($civicImpact['pointsToNext']), 'level' => $civicImpact['nextLevel']->name]) }}</p>
                            @else
                                <p class="pc-civic-dashboard__hint">{{ __('my_activity.highest_level') }}</p>
                            @endif
                        </div>
                        <div class="pc-civic-dashboard__progress-card">
                            @if ($civicImpact['nextLevel'])
                                <div class="pc-civic-dashboard__progress-label"><span>{{ __('my_activity.progress_to', ['level' => $civicImpact['nextLevel']->name]) }}</span><span>{{ number_format($civicImpact['balance']) }} / {{ number_format($civicImpact['nextLevel']->minimum_points) }}</span></div>
                                <div class="pc-civic-dashboard__progress-track" role="progressbar" aria-label="{{ __('my_activity.progress_to', ['level' => $civicImpact['nextLevel']->name]) }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $civicImpact['progress'] }}"><span style="width: {{ $civicImpact['progress'] }}%"></span></div>
                            @else
                                <div class="pc-civic-dashboard__progress-label"><span>{{ __('my_activity.impact_leader') }}</span><span>{{ number_format($civicImpact['balance']) }} {{ __('my_activity.points') }}</span></div>
                                <div class="pc-civic-dashboard__progress-track" role="progressbar" aria-label="{{ __('my_activity.maximum_status') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="100"><span class="pc-civic-dashboard__progress-complete"></span></div>
                            @endif
                            <div class="pc-civic-dashboard__stats">
                                <div><p>{{ $civicImpact['stats']['contributions'] }}</p><span>{{ __('my_activity.verified_contributions') }}</span></div>
                                <div><p>{{ $civicImpact['stats']['activities'] }}</p><span>{{ __('my_activity.activities_completed') }}</span></div>
                                <div><p>{{ $civicImpact['stats']['resolved'] }}</p><span>{{ __('my_activity.issues_resolved') }}</span></div>
                            </div>
                        </div>
                    </div>
                    <div class="pc-civic-dashboard__achievements">
                        @forelse (collect($civicImpact['achievements'])->where('earned', true) as $achievement)
                            <span>{{ $achievement['name'] }}</span>
                        @empty
                            <p>{{ __('my_activity.achievement_empty') }}</p>
                        @endforelse
                    </div>
                </section>
            @endif

            <section id="my-account" class="pc-card pc-card--padding-lg pc-stack">
                <div><p class="pc-eyebrow">{{ __('my_activity.account_information') }}</p><h2 class="pc-section-title">{{ __('my_activity.account') }}</h2></div>
                <dl class="pc-account-details"><dt>{{ __('my_activity.name') }}</dt><dd>{{ auth()->user()->name }}</dd><dt>{{ __('my_activity.email') }}</dt><dd>{{ auth()->user()->email }}</dd><dt>{{ __('my_activity.municipality') }}</dt><dd>{{ auth()->user()->municipality?->nameFor(app()->getLocale()) ?? __('my_activity.not_assigned') }}</dd></dl>
                <form method="POST" action="{{ route('activity.account.update') }}" class="pc-account-form">
                    @csrf
                    @method('PUT')
                    <label class="pc-field"><span class="pc-label">{{ __('my_activity.name') }}</span><input class="pc-input" name="name" value="{{ old('name', auth()->user()->name) }}" maxlength="120" required></label>
                    <label class="pc-field"><span class="pc-label">{{ __('my_activity.email') }}</span><input class="pc-input" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" maxlength="255" required></label>
                    <label class="pc-field"><span class="pc-label">{{ __('my_activity.current_password') }}</span><input class="pc-input" name="current_password" type="password" autocomplete="current-password" required></label>
                    @error('current_password')<p class="pc-form-error">{{ $message }}</p>@enderror
                    @error('email')<p class="pc-form-error">{{ $message }}</p>@enderror
                    <x-button type="submit" variant="outline">{{ __('my_activity.save_account') }}</x-button>
                </form>
                <form method="POST" action="{{ route('activity.password-reset') }}">
                    @csrf
                    <x-button type="submit" variant="outline">{{ __('my_activity.send_password_reset') }}</x-button>
                </form>
            </section>
        </div>
    </section>
</x-layouts.app>
