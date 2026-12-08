<x-layouts.app :title="__('smart_page.page_title')" :description="__('smart_page.page_description')" current="smart">
    <div class="pc-page">
        <div class="pc-container pc-stack">
            <header class="pc-smart-hero">
                <div class="pc-smart-hero__content">
                    <p class="pc-eyebrow">Smart Kosovo</p>
                    <h1 class="pc-page-title">{{ __('smart_page.page_title') }}</h1>
                    <p class="pc-description">{{ __('smart_page.page_description') }}</p>
                    @if (in_array(auth()->user()?->role, ['municipal_staff', 'municipal_admin'], true))
                        <p class="pc-card pc-smart-municipality-context" role="status">
                            @if ($municipality)
                                <strong>{{ __('smart.selected_municipality') }}:</strong> {{ $municipality->nameFor(app()->getLocale()) }}
                            @elseif ($needsMunicipality)
                                {{ __('smart.municipality_required') }} <a href="{{ route('account.complete.edit') }}">{{ __('community.complete_profile') }}</a>
                            @else
                                {{ __('smart.municipality_unavailable') }}
                            @endif
                        </p>
                    @endif
                </div>
                <div class="pc-smart-hero__actions">
                    <x-button href="#smart-map" variant="primary">{{ __('smart_page.explore_map') }}</x-button>
                    <x-button href="{{ route('community.index') }}" variant="outline">{{ __('smart_page.community_reports') }}</x-button>
                </div>
            </header>

            <section aria-label="{{ __('smart_page.statistics_label') }}" class="pc-grid-4 pc-smart-stats">
                @php
                    $statCards = [
                        ['key' => 'community_issues', 'label' => __('smart_page.approved_issues'), 'icon' => 'map-pin', 'tone' => 'info'],
                        ['key' => 'community_projects', 'label' => __('smart_page.community_projects'), 'icon' => 'building', 'tone' => 'success'],
                        ['key' => 'volunteer_activities', 'label' => __('smart_page.volunteer_activities'), 'icon' => 'heart-handshake', 'tone' => 'community'],
                        ['key' => 'announcements', 'label' => __('smart_page.announcements'), 'icon' => 'bell', 'tone' => 'warning'],
                    ];
                @endphp

                @foreach ($statCards as $stat)
                    <article class="pc-card pc-card--padding-md pc-smart-stat">
                        <div class="pc-smart-stat__header">
                            <span class="pc-smart-stat__icon pc-smart-stat__icon--{{ $stat['tone'] }}">
                                <x-icon name="{{ $stat['icon'] }}" class="h-4 w-4" />
                            </span>
                            <span class="pc-smart-stat__label">{{ $stat['label'] }}</span>
                        </div>
                        <strong class="pc-smart-stat__value">{{ $stats[$stat['key']] ?? 0 }}</strong>
                    </article>
                @endforeach
            </section>

            @auth
            <section id="smart-map" class="pc-smart-map-shell" aria-labelledby="smart-map-title">
                <div class="pc-card pc-card--padding-lg">
                    <div class="pc-smart-toolbar">
                        <div>
                            <p class="pc-eyebrow">{{ __('smart_page.public_map') }}</p>
                            <h2 id="smart-map-title" class="pc-section-title">{{ __('smart_page.map_heading') }}</h2>
                        </div>
                        <div class="pc-smart-toolbar__controls">
                            <label class="pc-field pc-smart-field" for="smart-query">
                                <span class="pc-label">{{ __('smart_page.search') }}</span>
                                <div class="pc-smart-search">
                                    <x-icon name="search" class="h-4 w-4" />
                                    <input id="smart-query" class="pc-input" type="search" placeholder="{{ __('smart_page.search_placeholder') }}" />
                                </div>
                            </label>
                            <label class="pc-field pc-smart-field" for="smart-municipality">
                                <span class="pc-label">{{ __('smart.municipality') }}</span>
                                <select id="smart-municipality" class="pc-input pc-select" @disabled($municipalityScopeLocked)>
                                    @unless ($municipalityScopeLocked)
                                        <option value="" @selected($municipality === null)>{{ __('smart.all_municipalities') }}</option>
                                    @endunless
                                    @foreach ($municipalities as $municipalityOption)
                                        <option value="{{ $municipalityOption->id }}" @selected($municipality?->id === $municipalityOption->id)>{{ $municipalityOption->nameFor(app()->getLocale()) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="pc-field pc-smart-field" for="smart-category">
                                <span class="pc-label">{{ __('smart_page.problem_category') }}</span>
                                <select id="smart-category" class="pc-input pc-select">
                                    <option value="all">{{ __('smart_page.all_problem_categories') }}</option>
                                    @foreach ($categories as $categoryOption)
                                        <option value="{{ $categoryOption->id }}">{{ $categoryOption->nameFor(app()->getLocale()) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="pc-field pc-smart-field" for="smart-layer">
                                <span class="pc-label">{{ __('smart_page.content_type') }}</span>
                                <select id="smart-layer" class="pc-input pc-select">
                                    <option value="all">{{ __('smart_page.all_public_information') }}</option>
                                    <option value="community_issue">{{ __('smart_page.community_issues') }}</option>
                                    <option value="community_project">{{ __('smart_page.community_projects') }}</option>
                                    <option value="volunteer_activity">{{ __('smart_page.volunteer_activities') }}</option>
                                    <option value="announcement">{{ __('smart_page.announcements') }}</option>
                                </select>
                            </label>
                            <label class="pc-field pc-smart-field" for="smart-source">
                                <span class="pc-label">{{ __('smart.source') }}</span>
                                <select id="smart-source" class="pc-input pc-select">
                                    <option value="all">{{ __('smart_page.all_systems') }}</option>
                                    <option value="community">{{ __('smart_page.my_community') }}</option>
                                    <option value="municipality">{{ __('smart_page.municipal_notices') }}</option>
                                    <option value="volunteering">{{ __('smart_page.together_kosovo') }}</option>
                                </select>
                            </label>
                            <button id="smart-reset" class="pc-btn pc-btn--outline pc-btn--sm" type="button">{{ __('smart_page.clear_filters') }}</button>
                        </div>
                    </div>

                    <div class="pc-smart-layout">
                        <aside class="pc-smart-sidebar" aria-label="{{ __('smart_page.filters_legend') }}">
                            <div class="pc-smart-panel">
                                <p class="pc-eyebrow">{{ __('smart_page.map_legend') }}</p>
                                <ul class="pc-smart-legend">
                                    <li><span class="pc-smart-legend__dot pc-smart-legend__dot--community"></span> {{ __('smart_page.community_issues') }}</li>
                                    <li><span class="pc-smart-legend__dot pc-smart-legend__dot--project"></span> {{ __('smart_page.community_projects') }}</li>
                                    <li><span class="pc-smart-legend__dot pc-smart-legend__dot--volunteering"></span> {{ __('smart_page.volunteer_activities') }}</li>
                                    <li><span class="pc-smart-legend__dot pc-smart-legend__dot--announcement"></span> {{ __('smart_page.announcements') }}</li>
                                </ul>
                            </div>
                            <div class="pc-smart-panel">
                                <p class="pc-eyebrow">{{ __('smart.visible_results') }}</p>
                            <p id="smart-summary" class="pc-smart-summary">{{ __('smart_page.loading_map') }}</p>
                            </div>
                        </aside>

                        <div class="pc-smart-map-wrap">
                            <p class="pc-smart-map-note" role="note">{{ __('smart.map_privacy_note') }}</p>
                            <div id="smart-kosovo-map" aria-label="{{ __('smart_page.interactive_map') }}" role="application"></div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="pc-smart-details-row" aria-label="Public information and selected record">
                <div class="pc-card pc-card--padding-md">
                    <p class="pc-eyebrow">{{ __('smart_page.selected_information') }}</p>
                    <div id="smart-item-detail" class="pc-smart-detail-empty">
                        <h3>{{ __('smart_page.choose_map_feature') }}</h3>
                        <p>{{ __('smart_page.selected_feature_hint') }}</p>
                    </div>
                </div>
                <div class="pc-card pc-card--padding-md">
                    <p class="pc-eyebrow">{{ __('smart_page.latest_notices') }}</p>
                    <div class="pc-smart-list">
                        @forelse ($announcements as $announcement)
                            <article class="pc-smart-list-item">
                                <div>
                                    <strong>{{ __('smart_page.original_content') }}: {{ $announcement->title }}</strong>
                                    <p>{{ $announcement->municipality?->nameFor(app()->getLocale()) ?? __('smart.nationwide') }} · {{ $announcement->published_at?->locale(app()->getLocale())->translatedFormat('d M Y') }}</p>
                                </div>
                                <span class="pc-status pc-status--approved">{{ __('smart_page.published') }}</span>
                            </article>
                        @empty
                            <p class="pc-caption">{{ __('smart_page.no_notices') }}</p>
                        @endforelse
                    </div>
                </div>
            </section>

            <section class="pc-section" aria-labelledby="smart-results-title">
                <div class="pc-card pc-card--padding-lg">
                    <div class="pc-card-header">
                        <p class="pc-eyebrow">{{ __('smart_page.public_updates') }}</p>
                        <h3 id="smart-results-title" class="pc-section-title">{{ __('smart_page.current_information') }}</h3>
                    </div>
                    <ul id="smart-results-list" class="pc-smart-results-list" aria-live="polite"></ul>
                </div>
            </section>
            @else
                <section id="smart-map" class="pc-card pc-card--padding-lg pc-stack" aria-labelledby="smart-map-title">
                    <p class="pc-eyebrow">{{ __('smart_page.public_map') }}</p>
                    <h2 id="smart-map-title" class="pc-section-title">{{ __('smart_page.guest_heading') }}</h2>
                    <p class="pc-description">{{ __('smart.map_privacy_note') }}</p>
                    <p class="pc-description">{{ __('smart_page.guest_signin_hint') }}</p>
                    <x-button :href="route('login')" variant="primary">{{ __('navigation.login') }}</x-button>
                </section>
            @endauth
        </div>
    </div>

    @auth
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', async () => {
            if (!window.L) {
                await new Promise((resolve) => window.addEventListener('leaflet:ready', resolve, { once: true }));
            }
            const mapApiUrl = @json(route('smart.data'));
            const defaultCenter = [42.6026, 21.1158];
            const initialMunicipality = @json($municipality?->id);
            const municipalityLocked = @json($municipalityScopeLocked);
            const mapMessages = {
                loading: @json(__('smart.loading')),
                loadError: @json(__('smart.load_error')),
                publicItems: @json(__('smart.public_items')),
                mapMarkers: @json(__('smart.map_markers')),
                noResults: @json(__('smart.no_results')),
                chooseFeature: @json(__('smart_page.choose_map_feature')),
                featureHint: @json(__('smart_page.selected_feature_hint')),
                viewRecord: @json(__('smart_page.view_public_record')),
                communityIssue: @json(__('smart_page.community_issue_label')),
                communityProject: @json(__('smart_page.community_project_label')),
                volunteerActivity: @json(__('smart_page.volunteer_activity_label')),
                announcement: @json(__('smart_page.announcement_label')),
                publicInformation: @json(__('smart_page.public_information_label')),
                published: @json(__('smart_page.published')),
                publicRecord: @json(__('smart_page.public_record')),
                nationwide: @json(__('smart.nationwide')),
                publiclyAvailable: @json(__('smart_page.publicly_available')),
                noDescription: @json(__('smart_page.no_description')),
                view: @json(__('smart_page.view')),
                publicServiceLocation: @json(__('smart_page.public_service_location')),
                viewPublicRecord: @json(__('smart_page.view_public_record')),
                originalContent: @json(__('smart_page.original_content')),
                categoryLabel: @json(__('smart.category')),
                statusLabel: @json(__('community.reports.status')),
                clusterTitle: @json(__('smart_page.cluster_title')),
            };
            const map = window.L.map('smart-kosovo-map', {
                zoomControl: true,
                scrollWheelZoom: true,
                attributionControl: true,
            }).setView(defaultCenter, 7);

            window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);

            const markerLayer = window.L.layerGroup().addTo(map);
            const fields = {
                municipality: document.getElementById('smart-municipality'),
                category: document.getElementById('smart-category'),
                layer: document.getElementById('smart-layer'),
                source: document.getElementById('smart-source'),
                query: document.getElementById('smart-query'),
                summary: document.getElementById('smart-summary'),
                list: document.getElementById('smart-results-list'),
                detail: document.getElementById('smart-item-detail'),
                reset: document.getElementById('smart-reset'),
            };

            const layerStyles = {
                community_issue: { color: '#1b6fb8', fillColor: '#1b6fb8' },
                community_project: { color: '#0f766e', fillColor: '#0f766e' },
                volunteer_activity: { color: '#15803d', fillColor: '#15803d' },
                announcement: { color: '#64748b', fillColor: '#64748b' },
            };

            function textElement(tag, className, text) {
                const element = document.createElement(tag);
                if (className) {
                    element.className = className;
                }
                element.textContent = text ?? '';
                return element;
            }

            function publicRecordUrl(value) {
                try {
                    const url = new URL(value, window.location.origin);
                    return url.origin === window.location.origin ? `${url.pathname}${url.search}${url.hash}` : '#';
                } catch {
                    return '#';
                }
            }

            function featureTypeLabel(type) {
                return {
                    community_issue: mapMessages.communityIssue,
                    community_project: mapMessages.communityProject,
                    volunteer_activity: mapMessages.volunteerActivity,
                    announcement: mapMessages.announcement,
                }[type] ?? mapMessages.publicInformation;
            }

            function updateDetailPanel(item) {
                fields.detail.replaceChildren();

                if (!item) {
                    fields.detail.append(
                        textElement('h3', '', mapMessages.chooseFeature),
                        textElement('p', '', mapMessages.featureHint),
                    );
                    return;
                }

                const detail = textElement('div', 'pc-smart-detail', '');
                const tags = textElement('div', 'pc-smart-detail__tags', '');
                const link = textElement('a', 'pc-btn pc-btn--secondary pc-btn--sm', mapMessages.viewRecord);
                link.href = publicRecordUrl(item.url);
                tags.append(
                    textElement('span', 'pc-status pc-status--info', `${mapMessages.statusLabel}: ${item.status_label ?? String(item.status ?? '').replaceAll('_', ' ')}`),
                    textElement('span', 'pc-status pc-status--approved', `${mapMessages.categoryLabel}: ${item.category_label ?? item.category ?? mapMessages.publicInformation}`),
                );
                detail.append(
                    textElement('p', 'pc-eyebrow', featureTypeLabel(item.type)),
                    textElement('h3', '', item.title),
                    textElement('p', 'pc-smart-detail__meta', `${item.municipality ?? mapMessages.nationwide} · ${item.source_label ?? mapMessages.publicRecord} · ${mapMessages.published}: ${item.published_at ?? mapMessages.publiclyAvailable}`),
                    textElement('strong', '', mapMessages.originalContent),
                    textElement('p', '', item.description || mapMessages.noDescription),
                    tags,
                    link,
                );
                fields.detail.append(detail);
            }

            function renderResults(items) {
                fields.list.replaceChildren();

                if (!items.length) {
                    fields.list.append(textElement('li', 'pc-smart-empty', mapMessages.noResults));
                    return;
                }

                items.slice(0, 8).forEach((item) => {
                    const row = textElement('li', 'pc-smart-result-item', '');
                    const content = textElement('div', '', '');
                    const button = textElement('button', 'pc-btn pc-btn--outline pc-btn--sm', mapMessages.view);
                    button.type = 'button';
                    content.append(
                        textElement('p', 'pc-smart-result-tag', featureTypeLabel(item.type)),
                        textElement('h4', '', item.title),
                        textElement('p', '', `${item.municipality ?? mapMessages.publicRecord} · ${item.published_at ?? mapMessages.publiclyAvailable}`),
                    );
                    button.addEventListener('click', () => updateDetailPanel(item));
                    row.append(content, button);
                    fields.list.append(row);
                });
            }

            function markerFor(item) {
                const latitude = Number(item.latitude);
                const longitude = Number(item.longitude);
                if (!Number.isFinite(latitude) || !Number.isFinite(longitude) || latitude < -90 || latitude > 90 || longitude < -180 || longitude > 180) {
                    return null;
                }

                const slug = item.category_slug ?? '';
                const iconClass = slug.includes('road') ? 'road' : (slug.includes('streetlight') ? 'streetlight' : ((slug.includes('water') || slug.includes('sewage')) ? 'water' : ((slug.includes('waste') || slug.includes('environment')) ? 'leaf' : ((slug.includes('park') || slug.includes('infrastructure')) ? 'building' : 'pin'))));
                const icon = window.L.divIcon({
                    className: 'pc-problem-marker-wrap',
                    html: `<span class="pc-problem-marker pc-problem-marker--${iconClass}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg></span>`,
                    iconSize: [38, 42],
                    iconAnchor: [19, 38],
                });
                const marker = window.L.marker([latitude, longitude], { icon, keyboard: true, title: item.title });

                const popup = textElement('div', 'pc-map-popup', '');
                const link = textElement('a', '', mapMessages.viewPublicRecord);
                link.href = publicRecordUrl(item.url);
                popup.append(
                    textElement('strong', '', item.title),
                    textElement('p', '', featureTypeLabel(item.type)),
                    textElement('p', '', item.municipality ?? mapMessages.nationwide),
                    link,
                );
                marker.bindPopup(popup);

                marker.on('click', () => updateDetailPanel(item));
                return marker;
            }

            function clusterPopup(group) {
                const popup = textElement('div', 'pc-map-popup pc-smart-cluster-popup', '');
                popup.append(textElement('strong', '', mapMessages.clusterTitle.replace(':count', String(group.length))));
                const list = document.createElement('ul');
                list.className = 'pc-smart-cluster-popup__list';

                group.forEach((item) => {
                    const row = document.createElement('li');
                    const select = textElement('button', 'pc-smart-cluster-popup__select', item.title);
                    select.type = 'button';
                    select.addEventListener('click', () => updateDetailPanel(item));
                    const link = textElement('a', '', mapMessages.viewRecord);
                    link.href = publicRecordUrl(item.url);
                    row.append(select, link);
                    list.append(row);
                });

                popup.append(list);
                return popup;
            }

            async function loadData() {
                const params = new URLSearchParams();
                const municipality = fields.municipality.value;
                const category = fields.category.value;
                const source = fields.source.value;
                const search = fields.query.value.trim();

                if (municipality) {
                    params.set('municipality', municipality);
                }
                if (category && category !== 'all') {
                    params.set('category', category);
                }
                if (fields.layer.value && fields.layer.value !== 'all') {
                    params.set('layer', fields.layer.value);
                }
                if (source && source !== 'all') {
                    params.set('source', source);
                }
                if (search) {
                    params.set('q', search);
                }

                fields.summary.textContent = mapMessages.loading;
                let response;
                try {
                    response = await fetch(`${mapApiUrl}?${params.toString()}`, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                } catch {
                    fields.summary.textContent = mapMessages.loadError;
                    return;
                }
                if (!response.ok) {
                    fields.summary.textContent = mapMessages.loadError;
                    return;
                }
                const payload = await response.json();
                const items = Array.isArray(payload.items) ? payload.items : [];
                const markers = items.filter((item) => {
                    const latitude = Number(item.latitude);
                    const longitude = Number(item.longitude);
                    return item.latitude != null && item.longitude != null && Number.isFinite(latitude) && Number.isFinite(longitude) && latitude >= -90 && latitude <= 90 && longitude >= -180 && longitude <= 180;
                });

                markerLayer.clearLayers();
                const groups = new Map();
                markers.forEach((item) => {
                    const point = window.L.latLng(Number(item.latitude), Number(item.longitude));
                    const projected = map.project(point, map.getZoom());
                    const key = `${Math.floor(projected.x / 52)}:${Math.floor(projected.y / 52)}`;
                    if (!groups.has(key)) groups.set(key, []);
                    groups.get(key).push(item);
                });
                groups.forEach((group) => {
                    if (group.length === 1) {
                        const marker = markerFor(group[0]);
                        if (marker) markerLayer.addLayer(marker);
                        return;
                    }
                    const locations = group.map((item) => [Number(item.latitude), Number(item.longitude)]);
                    const cluster = window.L.marker(locations[0], { icon: window.L.divIcon({
                        className: 'pc-problem-cluster-wrap',
                        html: `<span class="pc-problem-cluster">${group.length}</span>`,
                        iconSize: [44, 44], iconAnchor: [22, 22],
                    }), keyboard: true, title: `${group.length} ${mapMessages.communityIssue}` });
                    cluster.bindPopup(clusterPopup(group), { maxWidth: 340 });
                    cluster.on('click', () => {
                        const bounds = window.L.latLngBounds(locations);
                        if (bounds.getNorthEast().equals(bounds.getSouthWest())) {
                            map.setView(locations[0], Math.min(18, Math.max(map.getZoom(), 12)));
                        } else {
                            map.fitBounds(bounds.pad(0.3), { maxZoom: 18 });
                        }
                        cluster.openPopup();
                    });
                    markerLayer.addLayer(cluster);
                });

                fields.summary.textContent = `${items.length} ${mapMessages.publicItems} · ${markers.length} ${mapMessages.mapMarkers}`;
                renderResults(items);
                updateDetailPanel(items[0] ?? null);

                if (markers.length) {
                    const bounds = window.L.latLngBounds(markers.map((item) => [Number(item.latitude), Number(item.longitude)]));
                    map.fitBounds(bounds.pad(0.2), { maxZoom: 11 });
                } else {
                    map.setView(defaultCenter, 7);
                }
            }

            [
                fields.municipality,
                fields.category,
                fields.layer,
                fields.source,
                fields.query,
            ].forEach((field) => {
                field.addEventListener('input', () => {
                    if (field === fields.query) {
                        window.clearTimeout(field._searchTimer);
                        field._searchTimer = window.setTimeout(loadData, 250);
                        return;
                    }
                    loadData();
                });

                field.addEventListener('change', loadData);
            });

            fields.reset.addEventListener('click', () => {
                fields.municipality.value = municipalityLocked && initialMunicipality !== null ? String(initialMunicipality) : '';
                fields.category.value = 'all';
                fields.layer.value = 'all';
                fields.source.value = 'all';
                fields.query.value = '';
                loadData();
            });

            loadData();
            });
        </script>
    @endpush
    @endauth
</x-layouts.app>
