import L from 'leaflet';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import { submitReportWithProgress } from './report-upload-progress';

L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

const form = document.querySelector('[data-community-wizard]');

if (form instanceof HTMLFormElement) {
    const steps = [...form.querySelectorAll('[data-community-step]')];
    const previousButton = form.querySelector('[data-community-previous]');
    const nextButton = form.querySelector('[data-community-next]');
    const submitButton = form.querySelector('[data-community-submit]');
    const progress = form.querySelector('.pc-progress-bar');
    let communityMap = null;
    let activeStep = Number(form.dataset.initialStep) || 1;
    const categorySelect = form.querySelector('[data-community-category]');
    const subcategorySelect = form.querySelector('[data-community-subcategory]');
    const categoryGroup = (slug) => ({
        roads: ['roads-transportation', 'damaged-roads'].includes(slug),
        lighting: ['street-lighting-electricity', 'broken-streetlights'].includes(slug),
        waste: ['waste-cleanliness', 'waste-dumping'].includes(slug),
        water: ['water-sewage', 'water-supply', 'sewage-drainage'].includes(slug),
        public_space: ['parks-public-spaces', 'parks-playgrounds', 'buildings-infrastructure', 'public-infrastructure', 'public-space'].includes(slug),
        environment: ['environment-nature', 'environmental'].includes(slug),
        services: slug === 'public-services',
        animals: slug === 'animals-welfare',
        other: ['other-community', 'other-municipal'].includes(slug),
    });

    const updateCategoryFields = (clear = false) => {
        if (!(categorySelect instanceof HTMLSelectElement) || !(subcategorySelect instanceof HTMLSelectElement)) return;
        const slug = categorySelect.selectedOptions[0]?.dataset.categorySlug ?? '';
        const selected = subcategorySelect.value;
        const matching = [...subcategorySelect.options].some((option) => option.value === selected && option.dataset.category === slug);
        [...subcategorySelect.options].forEach((option) => {
            if (!option.value) return;
            option.disabled = option.dataset.category !== slug;
            option.hidden = option.disabled;
        });
        if (!matching) subcategorySelect.value = '';
        const groups = categoryGroup(slug);
        form.querySelectorAll('[data-community-detail-group]').forEach((group) => {
            const visible = Boolean(groups[group.dataset.communityDetailGroup]);
            group.hidden = !visible;
            group.querySelectorAll('input, textarea, select').forEach((field) => {
                field.disabled = !visible;
                if (clear && !visible) {
                    if (field.type === 'checkbox') field.checked = false;
                    else field.value = '';
                }
            });
        });
    };

    categorySelect?.addEventListener('change', () => {
        subcategorySelect.value = '';
        form.querySelectorAll('[data-community-detail-group] input, [data-community-detail-group] textarea, [data-community-detail-group] select').forEach((field) => {
            if (field.type === 'checkbox') field.checked = false;
            else field.value = '';
        });
        updateCategoryFields(true);
    });
    subcategorySelect?.addEventListener('change', () => updateCategoryFields(false));
    updateCategoryFields(false);

    const updateReview = () => {
        const values = {
            category: form.querySelector('[name="community_category_id"]')?.selectedOptions[0]?.textContent?.trim(),
            subcategory: form.querySelector('[name="community_subcategory"]')?.selectedOptions[0]?.textContent?.trim(),
            municipality: form.querySelector('[name="municipality_id"]')?.selectedOptions[0]?.textContent?.trim(),
            title: form.querySelector('[name="title"]')?.value,
            description: form.querySelector('[name="description"]')?.value,
            location: [form.querySelector('[name="locality_text"]')?.value, form.querySelector('[name="street_name"]')?.value, form.querySelector('[name="location_description"]')?.value].filter(Boolean).join(', '),
            photos: [...(form.querySelector('[name="photos[]"]')?.files ?? [])].map((file) => file.name).join(', '),
            videos: [...(form.querySelector('[name="videos[]"]')?.files ?? [])].map((file) => file.name).join(', '),
        };

        for (const [key, value] of Object.entries(values)) {
            const target = form.querySelector(`[data-community-review="${key}"]`);
            if (target) {
                target.textContent = value || '—';
            }
        }
    };

    const showStep = (stepNumber) => {
        activeStep = Math.min(Math.max(stepNumber, 1), steps.length);
        steps.forEach((step, index) => {
            step.hidden = index + 1 !== activeStep;
        });
        if (previousButton instanceof HTMLButtonElement) previousButton.hidden = activeStep === 1;
        if (nextButton instanceof HTMLButtonElement) nextButton.hidden = activeStep === steps.length;
        if (submitButton instanceof HTMLButtonElement) submitButton.hidden = activeStep !== steps.length;

        if (progress) {
            progress.setAttribute('aria-valuenow', String(activeStep));
            progress.setAttribute('aria-valuetext', form.dataset.stepLabel
                .replace(':step', String(activeStep))
                .replace(':total', String(steps.length)));
            progress.querySelector('span')?.style.setProperty('width', `${Math.round(activeStep / steps.length * 100)}%`);
        }
        form.querySelectorAll('.pc-progress-step').forEach((item, index) => {
            const state = index + 1 < activeStep ? 'complete' : (index + 1 === activeStep ? 'current' : 'pending');
            item.classList.remove('pc-progress-step--complete', 'pc-progress-step--current', 'pc-progress-step--pending');
            item.classList.add(`pc-progress-step--${state}`);
            if (index + 1 === activeStep) item.setAttribute('aria-current', 'step');
            else item.removeAttribute('aria-current');
        });
        if (activeStep === steps.length) updateReview();
        if (activeStep === 2 && communityMap) {
            requestAnimationFrame(() => communityMap.invalidateSize());
        }
        steps[activeStep - 1]?.querySelector('legend')?.focus({ preventScroll: true });
    };

    nextButton?.addEventListener('click', () => {
        const invalidField = steps[activeStep - 1]?.querySelector('input:invalid, select:invalid, textarea:invalid');
        if (invalidField instanceof HTMLElement) {
            invalidField.reportValidity();
            invalidField.focus();
            return;
        }
        showStep(activeStep + 1);
    });
    previousButton?.addEventListener('click', () => showStep(activeStep - 1));
    form.addEventListener('input', updateReview);
    form.addEventListener('change', updateReview);

    const municipalitySelect = form.querySelector('[data-community-municipality]');

    const mapElement = document.getElementById('community-report-map');
    if (mapElement instanceof HTMLElement) {
        const latitudeInput = form.querySelector('[data-community-latitude]');
        const longitudeInput = form.querySelector('[data-community-longitude]');
        const confirmedInput = form.querySelector('[data-community-location-confirmed]');
        const selection = form.querySelector('[data-map-selection]');
        const clearButton = form.querySelector('[data-map-clear]');
        const selectedMunicipality = municipalitySelect?.selectedOptions[0];
        const initialCenter = [Number(selectedMunicipality?.dataset.centerLat), Number(selectedMunicipality?.dataset.centerLng)];
        const center = initialCenter.every(Number.isFinite) && initialCenter[0] !== 0 && initialCenter[1] !== 0
            ? initialCenter
            : [42.6, 20.9];
        const map = L.map(mapElement, { scrollWheelZoom: false }).setView(center, 8);
        communityMap = map;
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>',
        }).addTo(map);
        let marker = null;
        const setPoint = (latitude, longitude) => {
            latitudeInput.value = latitude.toFixed(7);
            longitudeInput.value = longitude.toFixed(7);
            confirmedInput.value = '1';
            selection.textContent = `${mapElement.dataset.selectedLabel}: ${latitude.toFixed(5)}, ${longitude.toFixed(5)}`;
            marker?.remove();
            marker = L.marker([latitude, longitude], { draggable: true, keyboard: true }).addTo(map);
            marker.on('dragend', () => {
                const point = marker.getLatLng();
                latitudeInput.value = point.lat.toFixed(7);
                longitudeInput.value = point.lng.toFixed(7);
                selection.textContent = `${mapElement.dataset.selectedLabel}: ${point.lat.toFixed(5)}, ${point.lng.toFixed(5)}`;
                confirmedInput.value = '1';
            });
        };
        map.on('click', (event) => setPoint(event.latlng.lat, event.latlng.lng));
        const setTypedPoint = () => {
            const latitude = Number(latitudeInput.value);
            const longitude = Number(longitudeInput.value);
            if (latitudeInput.value && longitudeInput.value && Number.isFinite(latitude) && Number.isFinite(longitude)
                && latitude >= -90 && latitude <= 90 && longitude >= -180 && longitude <= 180) {
                confirmedInput.value = '1';
                selection.textContent = `${mapElement.dataset.selectedLabel}: ${latitude.toFixed(5)}, ${longitude.toFixed(5)}`;
                marker?.remove();
                marker = L.marker([latitude, longitude], { draggable: true, keyboard: true }).addTo(map);
                marker.on('dragend', () => {
                    const point = marker.getLatLng();
                    latitudeInput.value = point.lat.toFixed(7);
                    longitudeInput.value = point.lng.toFixed(7);
                    selection.textContent = `${mapElement.dataset.selectedLabel}: ${point.lat.toFixed(5)}, ${point.lng.toFixed(5)}`;
                    confirmedInput.value = '1';
                });
                map.setView([latitude, longitude], 15);
            } else {
                confirmedInput.value = '';
                marker?.remove();
                marker = null;
                selection.textContent = '';
            }
        };
        latitudeInput.addEventListener('change', setTypedPoint);
        longitudeInput.addEventListener('change', setTypedPoint);

        const initialLatitude = Number(mapElement.dataset.latitude);
        const initialLongitude = Number(mapElement.dataset.longitude);
        if (Number.isFinite(initialLatitude) && Number.isFinite(initialLongitude) && mapElement.dataset.latitude && mapElement.dataset.longitude) {
            setPoint(initialLatitude, initialLongitude);
            map.setView([initialLatitude, initialLongitude], 15);
        }
        clearButton?.addEventListener('click', () => {
            marker?.remove();
            marker = null;
            latitudeInput.value = '';
            longitudeInput.value = '';
            confirmedInput.value = '';
            selection.textContent = '';
        });

        municipalitySelect?.addEventListener('change', () => {
            const option = municipalitySelect.selectedOptions[0];
            const latitude = Number(option?.dataset.centerLat);
            const longitude = Number(option?.dataset.centerLng);
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude) || latitude === 0 || longitude === 0) return;
            marker?.remove();
            marker = null;
            latitudeInput.value = '';
            longitudeInput.value = '';
            confirmedInput.value = '';
            selection.textContent = '';
            map.setView([latitude, longitude], 12);
        });
    }

    const photoInput = form.querySelector('[name="photos[]"]');
    const photoList = form.querySelector('[data-community-file-list]');
    if (photoInput instanceof HTMLInputElement && photoList instanceof HTMLUListElement) {
        const previewUrls = [];
        photoInput.addEventListener('change', () => {
            previewUrls.forEach((url) => URL.revokeObjectURL(url));
            previewUrls.length = 0;
            const files = [...photoInput.files];
            photoList.replaceChildren();
            files.forEach((file, index) => {
                const item = document.createElement('li');
                const label = document.createElement('span');
                const remove = document.createElement('button');
                label.textContent = `${file.name} (${Math.ceil(file.size / 1024)} KB)`;
                if (file.type.startsWith('image/')) {
                    const preview = document.createElement('img');
                    preview.src = URL.createObjectURL(file);
                    previewUrls.push(preview.src);
                    preview.alt = '';
                    preview.width = 64;
                    preview.height = 48;
                    preview.className = 'pc-community-photo-preview';
                    item.prepend(preview);
                }
                remove.type = 'button';
                remove.textContent = 'Remove';
                remove.setAttribute('aria-label', `Remove ${file.name}`);
                remove.addEventListener('click', () => {
                    const transfer = new DataTransfer();
                    files.filter((_, fileIndex) => fileIndex !== index).forEach((selected) => transfer.items.add(selected));
                    photoInput.files = transfer.files;
                    photoInput.dispatchEvent(new Event('change', { bubbles: true }));
                });
                item.append(label, remove);
                photoList.append(item);
            });
            updateReview();
        });
        window.addEventListener('beforeunload', () => previewUrls.forEach((url) => URL.revokeObjectURL(url)), { once: true });
    }

    const videoInput = form.querySelector('[name="videos[]"]');
    const videoList = form.querySelector('[data-community-video-list]');
    const isSupportedVideo = (file) => {
        const extension = file.name.split('.').pop()?.toLowerCase();
        const expectedMimeType = { mp4: 'video/mp4', mov: 'video/quicktime' }[extension];
        return expectedMimeType !== undefined && (file.type === '' || file.type === expectedMimeType);
    };
    const maximumVideos = 2;
    const maximumVideoSize = 50 * 1024 * 1024;

    if (videoInput instanceof HTMLInputElement && videoList instanceof HTMLUListElement) {
        const renderVideos = () => {
            const files = [...videoInput.files];
            videoList.replaceChildren();
            files.forEach((file, index) => {
                const item = document.createElement('li');
                const label = document.createElement('span');
                const remove = document.createElement('button');
                label.textContent = `${file.name} (${Math.ceil(file.size / 1024)} KB)`;
                remove.type = 'button';
                remove.textContent = videoInput.dataset.removeLabel ?? '';
                remove.setAttribute('aria-label', `${videoInput.dataset.removeLabel ?? ''}: ${file.name}`);
                remove.addEventListener('click', () => {
                    const transfer = new DataTransfer();
                    files.filter((_, fileIndex) => fileIndex !== index).forEach((selected) => transfer.items.add(selected));
                    videoInput.files = transfer.files;
                    videoInput.dispatchEvent(new Event('change', { bubbles: true }));
                });
                item.append(label, remove);
                videoList.append(item);
            });
            updateReview();
        };

        videoInput.addEventListener('change', renderVideos);
        form.addEventListener('submit', (event) => {
            const files = [...videoInput.files];
            const error = files.length > maximumVideos
                ? videoInput.dataset.fileLimitError ?? ''
                : files.some((file) => !isSupportedVideo(file))
                    ? videoInput.dataset.fileTypeError ?? ''
                    : files.some((file) => file.size > maximumVideoSize)
                        ? videoInput.dataset.fileSizeError ?? ''
                        : '';
            if (error) {
                event.preventDefault();
                const errorElement = form.querySelector('[data-video-client-error]');
                if (errorElement instanceof HTMLElement) {
                    errorElement.textContent = error;
                    errorElement.hidden = false;
                }
                showStep(4);
                videoInput.focus();
                return;
            }
        });

        form.addEventListener('report-submit-approved', () => submitReportWithProgress(form));

        form.addEventListener('report-upload-validation-error', (event) => {
            const fields = event.detail?.fields ?? [];
            const step = fields.includes('municipality_id') || fields.some((field) => field.startsWith('municipality_locality_id'))
                ? 2
                : fields.some((field) => field.startsWith('photos') || field.startsWith('videos'))
                    ? 4
                    : fields.includes('confirm_accuracy')
                        ? 5
                        : fields.some((field) => ['title', 'description'].includes(field))
                            ? 3
                            : 1;
            showStep(step);
        });
    }

    showStep(activeStep);
}
