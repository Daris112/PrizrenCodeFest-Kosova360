import L from 'leaflet';

const element = document.getElementById('community-problem-map');

if (element instanceof HTMLElement) {
    const shell = element.closest('[data-community-map-shell]');
    const preview = shell?.querySelector('[data-map-preview]');
    const previewEmpty = shell?.querySelector('[data-map-preview-empty]');
    const previewContent = shell?.querySelector('[data-map-preview-content]');
    const result = document.querySelector('[data-map-result]');
    const tileWarning = document.querySelector('[data-map-tile-warning]');
    const loading = element.querySelector('[data-map-loading]');
    const categoryFilter = document.querySelector('[data-community-map-category]');
    const apiUrl = new URL(element.dataset.apiUrl, window.location.origin);
    const municipalityId = element.dataset.municipalityId;
    if (municipalityId) apiUrl.searchParams.set('municipality_id', municipalityId);

    const text = (tag, className, value) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        node.textContent = value ?? '';
        return node;
    };

    const categoryIcons = {
        road: '<path d="M8 3 5 21M16 3l3 18M12 5v2M12 11v2M12 17v2"/>',
        streetlight: '<path d="M9 18h6M10 22h4M8.2 14.5A7 7 0 1 1 15.8 14.5c-.9.7-1.3 1.5-1.4 2.5h-5c-.1-1-.5-1.8-1.2-2.5Z"/>',
        water: '<path d="M12 22a7 7 0 0 0 7-7c0-4-7-13-7-13S5 11 5 15a7 7 0 0 0 7 7Z"/>',
        leaf: '<path d="M20 4c-8 0-14 3-14 10a6 6 0 0 0 6 6c7 0 8-8 8-16Z"/><path d="M4 21c2-5 6-8 12-11"/>',
        building: '<path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/><path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01M16 14v.01M16 17v.01"/>',
        pin: '<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
    };

    const iconKey = (slug = '') => {
        if (slug.includes('road')) return 'road';
        if (slug.includes('streetlight')) return 'streetlight';
        if (slug.includes('water') || slug.includes('sewage') || slug.includes('drainage')) return 'water';
        if (slug.includes('waste') || slug.includes('environment')) return 'leaf';
        if (slug.includes('park') || slug.includes('infrastructure') || slug.includes('public-space')) return 'building';
        return 'pin';
    };

    const makeIcon = (slug, selected = false) => L.divIcon({
        className: `pc-problem-marker-wrap${selected ? ' is-selected' : ''}`,
        html: `<span class="pc-problem-marker pc-problem-marker--${iconKey(slug)}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${categoryIcons[iconKey(slug)]}</svg></span>`,
        iconSize: [38, 42],
        iconAnchor: [19, 38],
    });

    const map = L.map(element, { zoomControl: true, scrollWheelZoom: false }).setView(
        [Number(element.dataset.centerLat), Number(element.dataset.centerLng)],
        12,
    );
    const tiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);
    map.whenReady(() => {
        const zoomIn = element.querySelector('.leaflet-control-zoom-in');
        const zoomOut = element.querySelector('.leaflet-control-zoom-out');
        if (zoomIn) {
            zoomIn.title = element.dataset.zoomIn;
            zoomIn.setAttribute('aria-label', element.dataset.zoomIn);
        }
        if (zoomOut) {
            zoomOut.title = element.dataset.zoomOut;
            zoomOut.setAttribute('aria-label', element.dataset.zoomOut);
        }
    });
    const markerLayer = L.layerGroup().addTo(map);
    let reports = [];
    let selectedId = null;
    let requestController = null;
    let reloadTimer;
    let tileErrorShown = false;
    const retry = document.createElement('button');
    retry.type = 'button';
    retry.className = 'pc-btn pc-btn--outline pc-map-retry';
    retry.textContent = element.dataset.retry;
    retry.hidden = true;
    retry.addEventListener('click', () => loadReports());

    const clearSelection = () => {
        selectedId = null;
        if (previewContent) previewContent.hidden = true;
        if (previewEmpty) previewEmpty.hidden = false;
        renderMarkers();
    };

    const showReport = (report) => {
        selectedId = report.id;
        if (previewContent) {
            previewContent.replaceChildren();
            const eyebrow = text('p', 'pc-eyebrow', element.dataset.selected);
            const title = text('h2', '', report.title);
            const description = text('p', 'pc-community-map-preview-description', report.description);
            const translationNotices = (report.translation_notices ?? []).map((notice) => text('p', 'pc-caption', notice));
            const metadata = document.createElement('dl');
            metadata.className = 'pc-community-map-preview-meta';
            [
                [element.dataset.categoryLabel, report.category],
                [element.dataset.statusLabel, report.status],
                [element.dataset.localityLabel, report.locality || report.location || element.dataset.noLocation],
                [element.dataset.publishedLabel, report.published_at],
            ].filter(([, value]) => Boolean(value)).forEach(([label, value]) => {
                metadata.append(text('dt', '', label), text('dd', '', value));
            });
            const link = text('a', 'pc-btn pc-btn--primary', element.dataset.viewReport);
            link.href = report.url;
            previewContent.append(eyebrow, title, description, ...translationNotices, metadata, link);
            previewContent.hidden = false;
        }
        if (previewEmpty) previewEmpty.hidden = true;
        renderMarkers();
    };

    const showClusterList = (group) => {
        if (!previewContent) return;
        previewContent.replaceChildren(
            text('p', 'pc-eyebrow', element.dataset.clusterCount.replace(':count', String(group.length))),
            text('p', 'pc-community-map-preview-description', element.dataset.clusterHint),
        );
        const list = document.createElement('ul');
        list.className = 'pc-community-map-cluster-list';
        group.forEach((report) => {
            const item = document.createElement('li');
            const button = text('button', '', report.title);
            button.type = 'button';
            button.addEventListener('click', () => showReport(report));
            item.append(button);
            list.append(item);
        });
        previewContent.append(list);
        previewContent.hidden = false;
        if (previewEmpty) previewEmpty.hidden = true;
    };

    function renderMarkers() {
        markerLayer.clearLayers();
        const zoom = map.getZoom();
        const groups = new Map();
        reports.forEach((report) => {
            const point = L.latLng(report.latitude, report.longitude);
            const projected = map.project(point, zoom);
            const cell = zoom >= 18 ? 72 : 48;
            const key = `${Math.floor(projected.x / cell)}:${Math.floor(projected.y / cell)}`;
            if (!groups.has(key)) groups.set(key, []);
            groups.get(key).push(report);
        });

        groups.forEach((group) => {
            if (group.length > 1) {
                const locations = group.map((report) => [report.latitude, report.longitude]);
                const marker = L.marker(locations[0], {
                    icon: L.divIcon({
                        className: 'pc-problem-cluster-wrap',
                        html: `<span class="pc-problem-cluster">${group.length}</span>`,
                        iconSize: [44, 44],
                        iconAnchor: [22, 22],
                    }),
                    keyboard: true,
                    title: element.dataset.clusterCount.replace(':count', String(group.length)),
                });
                marker.on('click', () => {
                    const bounds = L.latLngBounds(locations);
                    if (bounds.getNorthEast().equals(bounds.getSouthWest())) map.setView(locations[0], Math.min(19, zoom + 4));
                    else map.fitBounds(bounds.pad(0.3), { maxZoom: Math.min(18, zoom + 5) });
                    showClusterList(group);
                });
                marker.addTo(markerLayer);
                return;
            }

            const report = group[0];
            const marker = L.marker([report.latitude, report.longitude], {
                icon: makeIcon(report.category_slug, report.id === selectedId),
                keyboard: true,
                title: report.title,
                alt: report.title,
            });
            marker.on('click', () => showReport(report));
            marker.addTo(markerLayer);
        });
    }

    const updateLoading = (message = '', busy = false) => {
        if (loading) {
            loading.hidden = !busy && message === '';
            loading.classList.toggle('is-error', Boolean(message) && !busy);
            const label = loading.querySelector('[data-map-loading-text]');
            if (label) label.textContent = message;
            retry.hidden = busy || message === '';
        }
    };

    const loadReports = async () => {
        requestController?.abort();
        requestController = new AbortController();
        const bounds = map.getBounds();
        const params = new URLSearchParams(apiUrl.searchParams);
        params.set('north', String(bounds.getNorth()));
        params.set('south', String(bounds.getSouth()));
        params.set('east', String(bounds.getEast()));
        params.set('west', String(bounds.getWest()));
        if (categoryFilter?.value) params.set('category', categoryFilter.value);
        else params.delete('category');
        updateLoading(element.dataset.loading, true);
        if (result) result.textContent = '';

        try {
            const response = await fetch(`${apiUrl.pathname}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: requestController.signal,
            });
            if (!response.ok) throw new Error(`Map data request failed with HTTP ${response.status}.`);
            const payload = await response.json();
            reports = Array.isArray(payload.items) ? payload.items : [];
            if (selectedId !== null && !reports.some((report) => report.id === selectedId)) clearSelection();
            renderMarkers();
            if (result) {
                const issueLabel = reports.length === 1 ? element.dataset.issueCountOne : element.dataset.issueCountMany;
                result.textContent = payload.truncated ? element.dataset.truncated : `${reports.length} ${issueLabel}`;
            }
            if (reports.length === 0) clearSelection();
            updateLoading('', false);
        } catch (error) {
            if (error.name === 'AbortError') return;
            console.error(error);
            reports = [];
            renderMarkers();
            updateLoading(element.dataset.loadError, false);
            if (result) result.textContent = element.dataset.loadError;
        }
    };

    const scheduleReload = () => {
        window.clearTimeout(reloadTimer);
        reloadTimer = window.setTimeout(loadReports, 180);
    };

    tiles.on('tileerror', () => {
        if (tileErrorShown) return;
        tileErrorShown = true;
        if (tileWarning) tileWarning.hidden = false;
    });

    map.on('moveend', () => {
        renderMarkers();
        scheduleReload();
    });
    map.on('click', clearSelection);
    categoryFilter?.addEventListener('change', loadReports);

    document.querySelector('[data-map-reset]')?.addEventListener('click', () => {
        map.setView([Number(element.dataset.centerLat), Number(element.dataset.centerLng)], 12);
        clearSelection();
        scheduleReload();
    });

    document.querySelector('[data-map-fullscreen]')?.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement) await document.exitFullscreen();
            else await shell?.requestFullscreen();
        } catch (error) {
            console.error('Unable to change map fullscreen state.', error);
        }
    });
    document.addEventListener('fullscreenchange', () => window.setTimeout(() => map.invalidateSize(), 100));

    shell?.querySelector('[data-map-preview-close]')?.addEventListener('click', clearSelection);
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element) || preview?.contains(event.target)) return;
        if (element.contains(event.target) || event.target.closest('.leaflet-control')) return;
        if (preview && !preview.hidden) clearSelection();
    });

    loading?.append(retry);
    map.whenReady(loadReports);
}
