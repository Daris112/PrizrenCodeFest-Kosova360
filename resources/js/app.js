const featureImports = [];

if (document.querySelector('[data-police-wizard]')) {
    featureImports.push(import('./police-report-wizard'), import('leaflet/dist/leaflet.css'));
}

if (document.querySelector('[data-community-wizard]')) {
    featureImports.push(import('./community-report-form'), import('./community-duplicate-suggestions'), import('leaflet/dist/leaflet.css'));
}

if (document.querySelector('#community-problem-map')) {
    featureImports.push(import('./community-map'), import('leaflet/dist/leaflet.css'));
}

if (document.querySelector('[data-report-location-map]')) {
    featureImports.push(import('./report-detail-map'), import('leaflet/dist/leaflet.css'));
}

if (document.querySelector('[data-intelligence-chat]')) {
    featureImports.push(import('./intelligence'));
}

if (document.querySelector('#smart-kosovo-map')) {
    featureImports.push(
        Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]).then(([leaflet]) => {
            window.L = leaflet.default;
            window.dispatchEvent(new Event('leaflet:ready'));
        }),
    );
}

Promise.all(featureImports).catch((error) => console.error('Page feature failed to load.', error));

if (document.querySelector('[data-analytics-payload]')) {
    import('./analytics');
}

const searchInput = document.querySelector('[data-search-suggestions]');

if (searchInput instanceof HTMLInputElement) {
    const suggestions = document.getElementById(searchInput.getAttribute('aria-controls'));
    const suggestionStatus = document.querySelector('[data-search-status]');
    let debounce;
    let requestController;

    const closeSuggestions = () => {
        if (suggestions instanceof HTMLElement) {
            suggestions.hidden = true;
            searchInput.setAttribute('aria-expanded', 'false');
        }
    };

    const setSuggestionStatus = (message) => {
        if (suggestionStatus instanceof HTMLElement) {
            suggestionStatus.textContent = message;
        }
    };

    const renderSuggestions = (results) => {
        if (!(suggestions instanceof HTMLElement)) {
            return;
        }

        suggestions.replaceChildren();
        results.forEach((result) => {
            const link = document.createElement('a');
            link.className = 'pc-search-suggestion';
            link.href = result.url;
            link.setAttribute('role', 'option');

            const category = document.createElement('span');
            category.className = 'pc-caption';
            category.textContent = result.category;
            const title = document.createElement('strong');
            title.textContent = result.title;
            const description = document.createElement('small');
            description.textContent = result.description;
            link.append(category, title, description);
            suggestions.append(link);
        });

        suggestions.hidden = results.length === 0;
        searchInput.setAttribute('aria-expanded', String(results.length > 0));
    };

    searchInput.addEventListener('input', () => {
        window.clearTimeout(debounce);
        requestController?.abort();
        const term = searchInput.value.trim();

        if (term.length < 2) {
            closeSuggestions();
            setSuggestionStatus('');
            return;
        }

        debounce = window.setTimeout(async () => {
            requestController = new AbortController();
            setSuggestionStatus(suggestionStatus?.dataset.loadingMessage ?? '');
            const url = new URL(searchInput.dataset.searchSuggestions, window.location.origin);
            url.searchParams.set('q', term);

            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: requestController.signal,
                });
                if (!response.ok) {
                    throw new Error(`Search suggestions failed with status ${response.status}.`);
                }
                const payload = await response.json();
                renderSuggestions(payload.results);
                setSuggestionStatus(payload.results.length === 0 ? (suggestionStatus?.dataset.emptyMessage ?? '') : '');
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error(error);
                    closeSuggestions();
                    setSuggestionStatus(suggestionStatus?.dataset.errorMessage ?? '');
                }
            }
        }, 250);
    });

    searchInput.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSuggestions();
        } else if (event.key === 'ArrowDown' && suggestions instanceof HTMLElement && !suggestions.hidden) {
            event.preventDefault();
            suggestions.querySelector('a')?.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.pc-search-input-wrap')) {
            closeSuggestions();
        }
    });
}

const notificationIndicator = document.querySelector('[data-notification-indicator][data-count-url]');

if (notificationIndicator instanceof HTMLAnchorElement) {
    const updateUnreadCount = async () => {
        try {
            const response = await fetch(notificationIndicator.dataset.countUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error(`Notification count refresh failed with status ${response.status}.`);
            }
            const payload = await response.json();

            document.querySelectorAll('[data-notification-count]').forEach((badge) => {
                badge.textContent = payload.count > 99 ? '99+' : String(payload.count);
                badge.hidden = payload.count === 0;
            });
            notificationIndicator.setAttribute(
                'aria-label',
                payload.count === 0
                    ? notificationIndicator.dataset.notificationLabel
                    : `${notificationIndicator.dataset.notificationLabel}, ${notificationIndicator.dataset.notificationUnreadLabel.replace('__COUNT__', String(payload.count))}`,
            );
        } catch (error) {
            console.error(error);
        }
    };

    window.setInterval(updateUnreadCount, 60_000);
}

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-modal-open]');

    if (opener) {
        const dialog = document.getElementById(opener.dataset.modalOpen);

        if (!(dialog instanceof HTMLDialogElement)) {
            console.error(`Modal dialog "${opener.dataset.modalOpen}" was not found.`);
            return;
        }

        dialog.showModal();
        return;
    }

    const closer = event.target.closest('[data-modal-close]');

    if (closer) {
        closer.closest('dialog')?.close();
    }
});

document.addEventListener('click', (event) => {
    if (event.target instanceof HTMLDialogElement && event.target.open) {
        event.target.close();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    const dialogs = document.querySelectorAll('dialog[open]');
    const topDialog = dialogs.item(dialogs.length - 1);

    if (topDialog instanceof HTMLDialogElement) {
        event.preventDefault();
        topDialog.close();
        return;
    }

    const openMenus = [...document.querySelectorAll('details[open]')];
    const topMenu = openMenus.at(-1);

    if (topMenu instanceof HTMLDetailsElement) {
        event.preventDefault();
        topMenu.open = false;
        topMenu.querySelector(':scope > summary')?.focus();
    }
});

document.addEventListener('toggle', (event) => {
    const menu = event.target;
    if (!(menu instanceof HTMLDetailsElement)) {
        return;
    }

    const summary = menu.querySelector(':scope > summary');
    if (!(summary instanceof HTMLElement)) {
        return;
    }

    summary.setAttribute('aria-expanded', String(menu.open));
    if (menu.classList.contains('pc-mobile-menu')) {
        summary.setAttribute('aria-label', menu.open ? summary.dataset.openLabel : summary.dataset.closedLabel);
    }
}, true);

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    document.querySelectorAll('details[open]').forEach((menu) => {
        if (!menu.contains(event.target)) {
            menu.open = false;
        }
    });
});

const pageMotionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
const revealTargets = document.querySelectorAll(
    'main > section, main section > article, main .pc-section-heading, main .pc-card, main .pc-dash-kpi, main .pc-super-stat, main .pc-community-stat, main .pc-police-service, main .pc-police-guidance, main .pc-smart-stat, main [data-reveal]',
);

if (!pageMotionPreference.matches && 'IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('pc-is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -36px 0px' });

    revealTargets.forEach((element, index) => {
        element.classList.add('pc-reveal');
        element.style.setProperty('--pc-reveal-delay', `${Math.min(index % 5, 4) * 65}ms`);
        revealObserver.observe(element);
    });
} else {
    revealTargets.forEach((element) => element.classList.add('pc-is-visible'));
}

const scrollProgressBar = document.getElementById('pc-scroll-progress-bar');
let scrollProgressQueued = false;

const updateScrollProgress = () => {
    if (!(scrollProgressBar instanceof HTMLElement)) return;
    const scrollableDistance = document.documentElement.scrollHeight - window.innerHeight;
    const progress = scrollableDistance > 0 ? (window.scrollY / scrollableDistance) * 100 : 0;
    scrollProgressBar.style.transform = `scaleX(${Math.min(100, Math.max(0, progress)) / 100})`;
    scrollProgressQueued = false;
};

window.addEventListener('scroll', () => {
    if (!scrollProgressQueued) {
        window.requestAnimationFrame(updateScrollProgress);
        scrollProgressQueued = true;
    }
}, { passive: true });
window.addEventListener('resize', updateScrollProgress, { passive: true });
updateScrollProgress();

const municipalitySearch = document.querySelector('[data-municipality-search]');
if (municipalitySearch instanceof HTMLInputElement) {
    const municipalityItems = [...document.querySelectorAll('[data-municipality-item]')];
    const municipalityEmpty = document.querySelector('[data-municipality-empty]');
    municipalitySearch.addEventListener('input', () => {
        const query = municipalitySearch.value.trim().toLocaleLowerCase();
        let visibleCount = 0;
        municipalityItems.forEach((item) => {
            const visible = item.dataset.name.includes(query);
            item.hidden = !visible;
            if (visible) visibleCount += 1;
        });
        if (municipalityEmpty instanceof HTMLElement) municipalityEmpty.hidden = visibleCount !== 0;
    });
}

const countTargets = document.querySelectorAll('[data-count-to], .pc-dash-kpi strong, .pc-super-stat strong, .pc-community-stat strong');
if (!pageMotionPreference.matches && 'IntersectionObserver' in window) {
    const counterObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const target = entry.target;
            const sourceText = target.textContent.trim();
            const value = Number.parseFloat(target.dataset.countTo ?? sourceText.replace(/[^\d.-]/g, ''));
            if (!Number.isFinite(value) || value < 1) return observer.unobserve(target);
            const decimalPlaces = target.dataset.countTo ? 0 : (sourceText.match(/\.(\d+)/)?.[1]?.length ?? 0);
            const prefix = target.dataset.countTo ? '' : (sourceText.match(/^[^\d-]*/)?.[0] ?? '');
            const suffix = target.dataset.countTo ? '' : (sourceText.match(/[^\d.\-]+$/)?.[0] ?? '');
            const duration = 900;
            const start = performance.now();
            const tick = (now) => {
                const progress = Math.min((now - start) / duration, 1);
                const eased = 1 - (1 - progress) ** 4;
                const number = value * eased;
                const formatted = new Intl.NumberFormat(document.documentElement.lang || undefined, {
                    minimumFractionDigits: decimalPlaces,
                    maximumFractionDigits: decimalPlaces,
                }).format(decimalPlaces ? number : Math.round(number));
                target.textContent = `${prefix}${formatted}${suffix}`;
                if (progress < 1) window.requestAnimationFrame(tick);
            };
            window.requestAnimationFrame(tick);
            observer.unobserve(target);
        });
    }, { threshold: 0.6 });
    countTargets.forEach((target) => counterObserver.observe(target));
}

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (!(link instanceof HTMLAnchorElement) || event.defaultPrevented || event.button !== 0
        || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey
        || link.target || link.hasAttribute('download')) return;

    const destination = new URL(link.href, window.location.href);
    if (destination.origin === window.location.origin && destination.pathname !== window.location.pathname) {
        document.documentElement.classList.add('pc-route-loading');
    }
});
window.addEventListener('pageshow', () => document.documentElement.classList.remove('pc-route-loading'));

document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', () => {
        const submitButton = form.querySelector('button[type="submit"]');
        submitButton?.classList.add('pc-submit-pending');
    }, { once: true });
});
