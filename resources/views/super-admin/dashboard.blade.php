<x-layouts.dashboard title="Platform Command Center" current="super-admin.dashboard">
    <!-- Welcome Command Banner -->
    <section class="pc-dash-banner">
        <div>
            <p class="pc-eyebrow text-[var(--pc-brand-accent)]">CENTRAL GOVERNANCE · KOSOVO</p>
            <h1>Kosovo, in one view.</h1>
            <p>Platform health, municipal aggregate analytics, and system accounts. Operational report contents remain strictly restricted by law.</p>
        </div>
        <div class="pc-dash-banner-actions">
            <a class="pc-btn pc-btn--primary" href="{{ route('super-admin.administrators') }}">
                <x-icon name="plus" class="h-4 w-4" />
                <span>Municipal Admins</span>
            </a>
            <a class="pc-btn pc-btn--outline" href="{{ route('super-admin.users') }}">
                <x-icon name="users" class="h-4 w-4" />
                <span>User Accounts</span>
            </a>
            <a class="pc-btn pc-btn--outline" href="{{ route('super-admin.account') }}">
                <x-icon name="settings" class="h-4 w-4" />
                <span>Governance</span>
            </a>
        </div>
    </section>

    <!-- Key Metrics Grid -->
    <section class="pc-dash-grid-4" aria-label="Platform Key Performance Indicators">
        <article class="pc-dash-kpi">
            <div class="pc-dash-kpi__header">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Accounts</span>
                <div class="pc-dash-kpi__icon">
                    <x-icon name="users" class="h-5 w-5" />
                </div>
            </div>
            <strong>{{ number_format($stats['users']) }}</strong>
            <span>Registered platform users</span>
            <small class="text-slate-400">Citizens, administrators & staff</small>
        </article>

        <article class="pc-dash-kpi">
            <div class="pc-dash-kpi__header">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Citizens</span>
                <div class="pc-dash-kpi__icon bg-emerald-50 text-emerald-600">
                    <x-icon name="user" class="h-5 w-5" />
                </div>
            </div>
            <strong class="text-emerald-950">{{ number_format($stats['citizens']) }}</strong>
            <span>Verified citizens</span>
            <small class="text-slate-400">Active civic participation</small>
        </article>

        <article class="pc-dash-kpi">
            <div class="pc-dash-kpi__header">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Municipal Admins</span>
                <div class="pc-dash-kpi__icon bg-blue-50 text-blue-600">
                    <x-icon name="building" class="h-5 w-5" />
                </div>
            </div>
            <strong class="text-blue-950">{{ number_format($stats['municipal_admins']) }}</strong>
            <span>Municipal administrators</span>
            <small class="text-slate-400">Across 38 municipalities</small>
        </article>

        <article class="pc-dash-kpi">
            <div class="pc-dash-kpi__header">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Aggregate Reports</span>
                <div class="pc-dash-kpi__icon bg-cyan-50 text-cyan-600">
                    <x-icon name="shield" class="h-5 w-5" />
                </div>
            </div>
            <strong class="text-slate-900">{{ number_format($stats['reports']) }}</strong>
            <span>Platform-wide volume</span>
            <small class="text-slate-400">Total aggregate records</small>
        </article>
    </section>

    <!-- Mid Section: Analytics & Governance -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Municipality Report Volumes (Chart) -->
        <article class="pc-card pc-card--padding-lg lg:col-span-7">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
                <div>
                    <p class="pc-eyebrow">Aggregate Volumes</p>
                    <h2 class="text-xl font-bold text-[var(--pc-brand-dark)]">Reports by Municipality</h2>
                </div>
                <span class="text-xs font-medium text-slate-500 bg-slate-100 px-2.5 py-1 rounded-full">Aggregates Only</span>
            </div>
            <p class="text-xs text-slate-500 mb-6">
                Operational report details and citizen identities are protected by law and isolated from platform administrators.
            </p>

            <div class="space-y-3.5 max-h-[22rem] overflow-y-auto pr-2" role="img" aria-label="Report count distribution">
                @php
                    $maxReports = $municipalities->max('reports_count') ?: 1;
                @endphp
                @foreach ($municipalities->sortByDesc('reports_count')->take(10) as $municipality)
                    @php
                        $percentage = max(4, (int) round(($municipality->reports_count / $maxReports) * 100));
                    @endphp
                    <div class="grid grid-cols-12 items-center gap-3 text-xs">
                        <span class="col-span-4 font-semibold text-slate-800 truncate">{{ $municipality->nameFor(app()->getLocale()) }}</span>
                        <div class="col-span-6 bg-slate-100 rounded-full h-3 overflow-hidden">
                            <div class="bg-gradient-to-r from-[var(--pc-brand-primary)] to-[var(--pc-brand-blue-500)] h-full rounded-full transition-all duration-500" style="width: {{ $percentage }}%"></div>
                        </div>
                        <span class="col-span-2 text-right font-bold text-slate-700 tabular-nums">{{ number_format($municipality->reports_count) }}</span>
                    </div>
                @endforeach
            </div>
        </article>

        <!-- Governance & Audit Trail -->
        <article class="pc-card pc-card--padding-lg lg:col-span-5">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
                <div>
                    <p class="pc-eyebrow">System Governance</p>
                    <h2 class="text-xl font-bold text-[var(--pc-brand-dark)]">Audit Activity</h2>
                </div>
                <a href="{{ route('super-admin.account') }}" class="text-xs font-semibold text-[var(--pc-brand-primary)] hover:underline">View All</a>
            </div>

            <div class="space-y-4 max-h-[22rem] overflow-y-auto pr-1">
                @forelse ($audits->take(6) as $audit)
                    <div class="flex items-start gap-3 p-3 rounded-xl bg-slate-50/70 border border-slate-100/80">
                        <span class="w-2.5 h-2.5 mt-1.5 rounded-full bg-[var(--pc-brand-primary)] shrink-0"></span>
                        <div class="min-w-0 flex-1">
                            <strong class="text-xs font-bold text-slate-900 block truncate">{{ str($audit->action)->replace('_', ' ')->headline() }}</strong>
                            <p class="text-[11px] text-slate-500 m-0 truncate">{{ $audit->target?->name ?? 'Account' }}</p>
                        </div>
                        <time class="text-[11px] text-slate-400 whitespace-nowrap">{{ $audit->created_at->diffForHumans(null, true) }}</time>
                    </div>
                @empty
                    <div class="text-center py-8 text-slate-400 text-xs">
                        <x-icon name="info" class="h-8 w-8 mx-auto mb-2 opacity-40" />
                        <p>No recent administrative audits recorded.</p>
                    </div>
                @endforelse
            </div>
        </article>
    </div>

    <!-- Municipalities Central Directory Table -->
    <section class="pc-card pc-card--padding-lg" aria-labelledby="municipality-table-title">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 mb-5 border-b border-slate-100">
            <div>
                <p class="pc-eyebrow">National Directory</p>
                <h2 id="municipality-table-title" class="text-xl font-bold text-[var(--pc-brand-dark)]">All {{ $stats['municipalities'] }} municipalities</h2>
                <p class="text-xs text-slate-500 m-0">Consolidated overview of user registrations and report activities.</p>
            </div>
            <div class="relative w-full sm:w-72">
                <input id="municipality-search" class="pc-input !min-h-[2.6rem] !text-xs !pl-9" type="search" placeholder="Search municipality..." autocomplete="off">
                <span class="absolute left-3 top-2.5 text-slate-400 pointer-events-none">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
            </div>
        </div>

        <div class="pc-table-wrap">
            <table class="pc-table" id="municipality-statistics">
                <thead>
                    <tr>
                        <th scope="col"><button type="button" class="flex items-center gap-1.5 font-bold hover:text-[var(--pc-brand-primary)]" data-sort="name">Municipality <span>↕</span></button></th>
                        <th scope="col"><button type="button" class="flex items-center gap-1.5 font-bold hover:text-[var(--pc-brand-primary)]" data-sort="users">Registered Users <span>↕</span></button></th>
                        <th scope="col"><button type="button" class="flex items-center gap-1.5 font-bold hover:text-[var(--pc-brand-primary)]" data-sort="admins">Admins <span>↕</span></button></th>
                        <th scope="col"><button type="button" class="flex items-center gap-1.5 font-bold hover:text-[var(--pc-brand-primary)]" data-sort="reports">Total Reports <span>↕</span></button></th>
                        <th scope="col"><button type="button" class="flex items-center gap-1.5 font-bold hover:text-[var(--pc-brand-primary)]" data-sort="community">Community <span>↕</span></button></th>
                        <th scope="col"><button type="button" class="flex items-center gap-1.5 font-bold hover:text-[var(--pc-brand-primary)]" data-sort="police">Police <span>↕</span></button></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($municipalities as $municipality)
                        <tr data-name="{{ mb_strtolower($municipality->nameFor(app()->getLocale())) }}"
                            data-users="{{ $municipality->users_count }}" data-admins="{{ $municipality->municipal_admins_count }}"
                            data-reports="{{ $municipality->reports_count }}" data-community="{{ $municipality->community_reports_count }}"
                            data-police="{{ $municipality->police_reports_count }}">
                            <th scope="row" class="font-semibold text-slate-900">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[var(--pc-brand-primary)]"></span>
                                    <span>{{ $municipality->nameFor(app()->getLocale()) }}</span>
                                </div>
                            </th>
                            <td class="tabular-nums text-slate-700">{{ number_format($municipality->users_count) }}</td>
                            <td class="tabular-nums">
                                @if ($municipality->municipal_admins_count > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        {{ number_format($municipality->municipal_admins_count) }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">0</span>
                                @endif
                            </td>
                            <td class="tabular-nums font-bold text-slate-900">{{ number_format($municipality->reports_count) }}</td>
                            <td class="tabular-nums text-slate-600">{{ number_format($municipality->community_reports_count) }}</td>
                            <td class="tabular-nums text-slate-600">{{ number_format($municipality->police_reports_count) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div id="municipality-empty" class="p-8 text-center text-slate-500 text-sm hidden">
                <x-icon name="search" class="h-6 w-6 mx-auto mb-2 opacity-50" />
                <p>No municipalities match your search query.</p>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            const municipalityTable = document.getElementById('municipality-statistics');
            if (municipalityTable) {
                const municipalityBody = municipalityTable.tBodies[0];
                const municipalityRows = Array.from(municipalityBody.rows);
                const municipalitySearch = document.getElementById('municipality-search');
                const municipalityEmpty = document.getElementById('municipality-empty');
                let municipalitySort = { key: 'name', direction: 1 };

                const filterMunicipalities = () => {
                    const term = municipalitySearch.value.trim().toLocaleLowerCase();
                    let visibleCount = 0;
                    municipalityRows.forEach((row) => {
                        const matches = row.dataset.name.includes(term);
                        row.style.display = matches ? '' : 'none';
                        if (matches) visibleCount++;
                    });
                    if (municipalityEmpty) {
                        municipalityEmpty.classList.toggle('hidden', visibleCount > 0);
                    }
                };

                municipalitySearch.addEventListener('input', filterMunicipalities);

                municipalityTable.querySelectorAll('[data-sort]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const key = button.dataset.sort;
                        municipalitySort = { key, direction: municipalitySort.key === key ? -municipalitySort.direction : 1 };
                        municipalityRows.sort((a, b) => {
                            if (key === 'name') {
                                return municipalitySort.direction * a.dataset.name.localeCompare(b.dataset.name);
                            }
                            return municipalitySort.direction * (Number(a.dataset[key]) - Number(b.dataset[key]));
                        }).forEach((row) => municipalityBody.appendChild(row));
                        filterMunicipalities();
                    });
                });
            }
        </script>
    @endpush
</x-layouts.dashboard>
