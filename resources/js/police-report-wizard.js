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

const form = document.querySelector('[data-police-wizard]');

if (form instanceof HTMLFormElement) {
    const steps = [...form.querySelectorAll('[data-wizard-step]')];
    const previousButton = form.querySelector('[data-wizard-previous]');
    const nextButton = form.querySelector('[data-wizard-next]');
    const submitButton = form.querySelector('[data-wizard-submit]');
    const progress = form.querySelector('.pc-progress-bar');
    let activeStep = Number(form.dataset.initialStep) || 1;
    const categorySelect = form.querySelector('[data-category-select]');
    const subcategorySelect = form.querySelector('[data-subcategory-select]');

    const updateCategoryFields = (clearIncompatible = false) => {
        if (!(categorySelect instanceof HTMLSelectElement) || !(subcategorySelect instanceof HTMLSelectElement)) {
            return;
        }

        const category = categorySelect.value;
        const selectedSubcategory = subcategorySelect.value;
        const available = [...subcategorySelect.options].filter((option) => option.dataset.category === category);

        [...subcategorySelect.options].forEach((option) => {
            if (option.value) {
                option.hidden = option.dataset.category !== category;
                option.disabled = option.dataset.category !== category;
            }
        });

        if (!available.some((option) => option.value === selectedSubcategory)) {
            subcategorySelect.value = '';
        }

        const groupMap = {
            vehicle: category === 'traffic_violations' && ['illegal_parking', 'reckless_driving', 'dangerous_driving'].includes(subcategorySelect.value),
            parking: category === 'traffic_violations' && subcategorySelect.value === 'illegal_parking',
            driving: category === 'traffic_violations' && ['reckless_driving', 'dangerous_driving'].includes(subcategorySelect.value),
            property: ['theft_property', 'theft', 'vandalism'].includes(category),
            general: ['public_disturbance', 'suspicious_activity', 'threats_harassment', 'other', 'fraud_scam', 'cybercrime'].includes(category),
        };

        form.querySelectorAll('[data-detail-group]').forEach((group) => {
            const isVisible = Boolean(groupMap[group.dataset.detailGroup]);
            group.hidden = !isVisible;
            group.querySelectorAll('input, textarea, select').forEach((field) => {
                field.disabled = !isVisible;
                if (!isVisible && clearIncompatible) {
                    if (field.type === 'checkbox') field.checked = false;
                    else field.value = '';
                }
            });
        });

        const extra = form.querySelector('[data-detail-extra]');
        if (extra) {
            const visible = Boolean(category && subcategorySelect.value);
            extra.hidden = !visible;
            const field = extra.querySelector('textarea');
            if (field) {
                field.disabled = !visible;
                if (!visible && clearIncompatible) field.value = '';
            }
        }

        const warning = form.querySelector('[data-traffic-warning]');
        if (warning) warning.hidden = !(category === 'traffic_violations' && ['reckless_driving', 'dangerous_driving'].includes(subcategorySelect.value));
    };

    categorySelect?.addEventListener('change', () => {
        subcategorySelect.value = '';
        updateCategoryFields(true);
    });
    subcategorySelect?.addEventListener('change', () => updateCategoryFields(true));
    updateCategoryFields(false);

    const mapElement = form.querySelector('#police-report-map');
    if (mapElement instanceof HTMLElement) {
        const latitudeInput = form.querySelector('[data-police-latitude]');
        const longitudeInput = form.querySelector('[data-police-longitude]');
        const selection = form.querySelector('[data-police-map-selection]');
        const confirmedInput = form.querySelector('[data-police-location-confirmed]');
        const municipalitySelect = form.querySelector('[name="municipality_id"]');
        const leaflet = L;
        const map = leaflet.map(mapElement, { scrollWheelZoom: false }).setView([42.6, 20.9], 8);
        leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);
        let marker;
        const setPoint = (latitude, longitude) => {
            latitudeInput.value = latitude.toFixed(7);
            longitudeInput.value = longitude.toFixed(7);
            confirmedInput.value = '1';
            selection.textContent = `${mapElement.dataset.selectedLabel}: ${latitude.toFixed(5)}, ${longitude.toFixed(5)}`;
            marker?.remove();
            marker = leaflet.marker([latitude, longitude], { draggable: true }).addTo(map);
            marker.on('dragend', (event) => setPoint(event.target.getLatLng().lat, event.target.getLatLng().lng));
        };
        map.on('click', (event) => setPoint(event.latlng.lat, event.latlng.lng));
        if (latitudeInput.value && longitudeInput.value) {
            const latitude = Number(latitudeInput.value);
            const longitude = Number(longitudeInput.value);
            map.setView([latitude, longitude], 15);
            setPoint(latitude, longitude);
        }
        municipalitySelect?.addEventListener('change', () => {
            const option = municipalitySelect.selectedOptions[0];
            const latitude = Number(option?.dataset.centerLat);
            const longitude = Number(option?.dataset.centerLng);
            if (Number.isFinite(latitude) && Number.isFinite(longitude) && latitude && longitude) map.setView([latitude, longitude], 12);
        });
        window.setTimeout(() => map.invalidateSize(), 0);
    }

    const updateReview = () => {
        const values = {
            category: form.querySelector('[name="category"]')?.selectedOptions[0]?.textContent?.trim(),
            title: form.querySelector('[name="title"]')?.value,
            source_locale: form.querySelector('[name="source_locale"]')?.selectedOptions[0]?.textContent?.trim(),
            description: form.querySelector('[name="description"]')?.value,
            incident_date: form.querySelector('[name="incident_date"]')?.value,
            location_description: form.querySelector('[name="location_description"]')?.value,
            attachments: [...(form.querySelector('[name="attachments[]"]')?.files ?? [])]
                .map((file) => file.name)
                .join(', '),
            videos: [...(form.querySelector('[name="videos[]"]')?.files ?? [])]
                .map((file) => file.name)
                .join(', '),
        };

        for (const [key, value] of Object.entries(values)) {
            const target = form.querySelector(`[data-review="${key}"]`);

            if (target) {
                target.textContent = value || target.dataset.empty || '—';
            }
        }
    };

    const showStep = (stepNumber, shouldScroll = false) => {
        activeStep = Math.min(Math.max(stepNumber, 1), steps.length);
        steps.forEach((step, index) => {
            step.hidden = index + 1 !== activeStep;
        });

        if (previousButton instanceof HTMLButtonElement) {
            previousButton.hidden = activeStep === 1;
        }
        if (nextButton instanceof HTMLButtonElement) {
            nextButton.hidden = activeStep === steps.length;
        }
        if (submitButton instanceof HTMLButtonElement) {
            submitButton.hidden = activeStep !== steps.length;
        }

        const progressValue = Math.round((activeStep / steps.length) * 100);
        if (progress) {
            progress.setAttribute('aria-valuenow', String(activeStep));
            progress.setAttribute('aria-valuetext', `Step ${activeStep} of ${steps.length}`);
            progress.querySelector('span')?.style.setProperty('width', `${progressValue}%`);
        }

        form.querySelectorAll('.pc-progress-step').forEach((item, index) => {
            const state = index + 1 < activeStep ? 'complete' : (index + 1 === activeStep ? 'current' : 'pending');
            item.classList.remove('pc-progress-step--complete', 'pc-progress-step--current', 'pc-progress-step--pending');
            item.classList.add(`pc-progress-step--${state}`);

            if (index + 1 === activeStep) {
                item.setAttribute('aria-current', 'step');
            } else {
                item.removeAttribute('aria-current');
            }
        });

        if (activeStep === steps.length) {
            updateReview();
        }

        steps[activeStep - 1]?.querySelector('legend')?.focus({ preventScroll: true });
        if (shouldScroll) {
            steps[activeStep - 1]?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    };

    nextButton?.addEventListener('click', () => {
        const currentStep = steps[activeStep - 1];
        const invalidField = currentStep?.querySelector('input:invalid, select:invalid, textarea:invalid');

        if (invalidField instanceof HTMLElement) {
            invalidField.reportValidity();
            invalidField.focus();
            return;
        }

        showStep(activeStep + 1, true);
    });

    previousButton?.addEventListener('click', () => showStep(activeStep - 1, true));

    form.addEventListener('input', (event) => {
        if (event.target instanceof HTMLElement && event.target.matches('[name="title"], [name="description"], [name="incident_date"], [name="location_description"]')) {
            updateReview();
        }
    });

    const fileInput = form.querySelector('[name="attachments[]"]');
    const fileList = form.querySelector('[data-file-list]');
    const attachmentError = form.querySelector('[data-attachment-client-error]');
    const allowedTypes = new Set(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);
    const imageTypes = new Set(['image/jpeg', 'image/png', 'image/webp']);
    const maximumAttachments = 5;
    const maximumFileSize = 10 * 1024 * 1024;
    let previewUrls = [];

    if (fileInput instanceof HTMLInputElement && fileList instanceof HTMLUListElement && attachmentError instanceof HTMLElement) {
        const setAttachmentError = (message = '') => {
            attachmentError.textContent = message;
            attachmentError.hidden = !message;
            fileInput.setAttribute('aria-invalid', message ? 'true' : 'false');
        };

        fileInput.addEventListener('change', () => {
            const selectedFiles = [...fileInput.files];
            previewUrls.forEach((url) => URL.revokeObjectURL(url));
            previewUrls = [];
            fileList.replaceChildren();

            let uploadError = '';
            if (selectedFiles.length > maximumAttachments) {
                uploadError = fileInput.dataset.fileLimitError ?? '';
            } else if (selectedFiles.some((file) => !allowedTypes.has(file.type))) {
                uploadError = fileInput.dataset.fileTypeError ?? '';
            } else if (selectedFiles.some((file) => file.size > maximumFileSize)) {
                uploadError = fileInput.dataset.fileSizeError ?? '';
            }

            setAttachmentError(uploadError);

            selectedFiles.forEach((file, index) => {
                const item = document.createElement('li');
                const name = document.createElement('span');
                const remove = document.createElement('button');
                const details = document.createElement('div');

                details.className = 'pc-police-file-details';
                name.textContent = `${file.name} (${Math.ceil(file.size / 1024)} KB)`;

                if (imageTypes.has(file.type)) {
                    const preview = document.createElement('img');
                    const previewUrl = URL.createObjectURL(file);
                    previewUrls.push(previewUrl);
                    preview.src = previewUrl;
                    preview.alt = `${fileInput.dataset.previewLabel ?? ''} ${index + 1}`.trim();
                    preview.className = 'pc-police-file-preview';
                    details.append(preview);
                }

                remove.type = 'button';
                remove.textContent = fileInput.dataset.removeLabel ?? '';
                remove.setAttribute('aria-label', `${fileInput.dataset.removeLabel ?? ''}: ${file.name}`);
                remove.addEventListener('click', () => {
                    const transfer = new DataTransfer();
                    selectedFiles.filter((_, fileIndex) => fileIndex !== index).forEach((selected) => transfer.items.add(selected));
                    fileInput.files = transfer.files;
                    fileInput.dispatchEvent(new Event('change', { bubbles: true }));
                });

                details.append(name);
                item.append(details, remove);
                fileList.append(item);
            });

            updateReview();
        });

        form.addEventListener('submit', (event) => {
            const selectedFiles = [...fileInput.files];
            let error = '';

            if (selectedFiles.length > maximumAttachments) {
                error = fileInput.dataset.fileLimitError ?? '';
            } else if (selectedFiles.some((file) => !allowedTypes.has(file.type))) {
                error = fileInput.dataset.fileTypeError ?? '';
            } else if (selectedFiles.some((file) => file.size > maximumFileSize)) {
                error = fileInput.dataset.fileSizeError ?? '';
            } else if (!selectedFiles.some((file) => imageTypes.has(file.type))) {
                error = fileInput.dataset.photoRequired ?? '';
            }

            if (error) {
                event.preventDefault();
                setAttachmentError(error);
                showStep(3, true);
                fileInput.focus();
            } else {
                setAttachmentError();
            }
        });
    }

    const videoInput = form.querySelector('[name="videos[]"]');
    const videoList = form.querySelector('[data-video-file-list]');
    const videoError = form.querySelector('[data-video-client-error]');
    const isSupportedVideo = (file) => {
        const extension = file.name.split('.').pop()?.toLowerCase();
        const expectedMimeType = { mp4: 'video/mp4', mov: 'video/quicktime' }[extension];
        return expectedMimeType !== undefined && (file.type === '' || file.type === expectedMimeType);
    };
    const maximumVideos = 2;
    const maximumVideoSize = 50 * 1024 * 1024;

    if (videoInput instanceof HTMLInputElement && videoList instanceof HTMLUListElement && videoError instanceof HTMLElement) {
        const updateVideoError = (message = '') => {
            videoError.textContent = message;
            videoError.hidden = !message;
            videoInput.setAttribute('aria-invalid', message ? 'true' : 'false');
        };

        videoInput.addEventListener('change', () => {
            const files = [...videoInput.files];
            videoList.replaceChildren();
            let error = '';
            if (files.length > maximumVideos) error = videoInput.dataset.fileLimitError ?? '';
            else if (files.some((file) => !isSupportedVideo(file))) error = videoInput.dataset.fileTypeError ?? '';
            else if (files.some((file) => file.size > maximumVideoSize)) error = videoInput.dataset.fileSizeError ?? '';
            updateVideoError(error);

            files.forEach((file, index) => {
                const item = document.createElement('li');
                const name = document.createElement('span');
                const remove = document.createElement('button');
                name.textContent = `${file.name} (${Math.ceil(file.size / 1024)} KB)`;
                remove.type = 'button';
                remove.textContent = videoInput.dataset.removeLabel ?? '';
                remove.setAttribute('aria-label', `${videoInput.dataset.removeLabel ?? ''}: ${file.name}`);
                remove.addEventListener('click', () => {
                    const transfer = new DataTransfer();
                    files.filter((_, fileIndex) => fileIndex !== index).forEach((selected) => transfer.items.add(selected));
                    videoInput.files = transfer.files;
                    videoInput.dispatchEvent(new Event('change', { bubbles: true }));
                });
                item.append(name, remove);
                videoList.append(item);
            });
            updateReview();
        });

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
                updateVideoError(error);
                showStep(3, true);
                videoInput.focus();
                return;
            }

            updateVideoError();
            queueMicrotask(() => {
                const progress = form.querySelector('[data-upload-progress]');
                if (!event.defaultPrevented && progress instanceof HTMLElement) progress.hidden = false;
            });
        });
    }

    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        event.preventDefault();
        submitReportWithProgress(form);
    });

    form.addEventListener('report-upload-validation-error', (event) => {
        const fields = event.detail?.fields ?? [];
        const step = fields.some((field) => field.startsWith('attachments') || field.startsWith('videos'))
            ? 3
            : fields.some((field) => ['confirm_accuracy', 'is_anonymous'].includes(field))
                ? 4
                : fields.includes('category')
                    ? 1
                    : 2;
        showStep(step, true);
    });

    showStep(activeStep);
}
