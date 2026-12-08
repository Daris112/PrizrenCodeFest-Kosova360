const form = document.querySelector('[data-community-wizard][data-duplicate-suggestions-url]');

if (form instanceof HTMLFormElement) {
    const dialog = document.querySelector('[data-duplicate-warning-dialog]');
    const list = dialog?.querySelector('[data-duplicate-warning-list]');
    const status = form.querySelector('[data-duplicate-check-status]');
    const retryButton = form.querySelector('[data-duplicate-check-retry]');
    const submitAnywayButton = dialog?.querySelector('[data-duplicate-submit-anyway]');
    const continueEditingButton = dialog?.querySelector('[data-duplicate-continue-editing]');
    const checkToken = form.querySelector('[name="duplicate_check_token"]');
    const warningAcknowledged = form.querySelector('[name="duplicate_warning_acknowledged"]');
    const consent = form.querySelector('[data-duplicate-ai-consent]');
    const submitButtons = [...form.querySelectorAll('button[type="submit"], input[type="submit"]')];
    const fingerprintFields = [
        'community_category_id', 'municipality_id', 'title', 'description',
        'locality_text', 'street_name', 'latitude', 'longitude',
    ];
    let checkedFingerprint = null;
    let suggestions = [];
    let checking = false;
    let submitting = false;
    let bypassCheck = false;
    let submitter = null;

    const fingerprint = () => JSON.stringify(fingerprintFields.map((name) => {
        const field = form.elements.namedItem(name);
        return field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement
            ? field.value.trim()
            : '';
    }));

    const setChecking = (isChecking) => {
        checking = isChecking;
        submitButtons.forEach((button) => {
            button.disabled = isChecking;
        });
    };

    const renderSuggestions = () => {
        if (!(list instanceof HTMLElement)) return;
        list.replaceChildren();

        suggestions.forEach((suggestion) => {
            const item = document.createElement('li');
            item.className = 'pc-duplicate-warning-item';
            const title = document.createElement('a');
            title.href = suggestion.url;
            title.target = '_blank';
            title.rel = 'noopener noreferrer';
            title.textContent = suggestion.title;
            const metadata = document.createElement('p');
            metadata.textContent = [
                suggestion.category,
                suggestion.municipality,
                suggestion.locality,
                suggestion.created_at,
                suggestion.status,
            ].filter(Boolean).join(' · ');
            const reviewLink = document.createElement('a');
            reviewLink.href = suggestion.url;
            reviewLink.target = '_blank';
            reviewLink.rel = 'noopener noreferrer';
            reviewLink.textContent = suggestion.review_label;
            item.append(title, metadata, reviewLink);
            list.append(item);
        });
    };

    const openWarning = () => {
        if (!(dialog instanceof HTMLDialogElement)) return;
        renderSuggestions();
        if (!dialog.open) dialog.showModal();
    };

    const continueSubmission = () => {
        if (submitting || !(warningAcknowledged instanceof HTMLInputElement)) return;
        warningAcknowledged.value = suggestions.length > 0 ? '1' : '0';
        if (dialog instanceof HTMLDialogElement && dialog.open) dialog.close();
        bypassCheck = true;
        form.requestSubmit(submitter instanceof HTMLElement ? submitter : undefined);
    };

    const requestCheck = async () => {
        if (!(checkToken instanceof HTMLInputElement)) return;
        const startedFingerprint = fingerprint();
        const getValue = (name) => {
            const field = form.elements.namedItem(name);
            return field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement
                ? field.value.trim()
                : '';
        };
        const token = form.querySelector('[name="_token"]');
        const csrfToken = token instanceof HTMLInputElement ? token.value : '';

        setChecking(true);
        if (status instanceof HTMLElement) {
            status.hidden = false;
            status.textContent = form.dataset.suggestionsLoading ?? '';
        }
        if (retryButton instanceof HTMLButtonElement) retryButton.hidden = true;

        try {
            const response = await fetch(form.dataset.duplicateSuggestionsUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    community_category_id: getValue('community_category_id'),
                    municipality_id: getValue('municipality_id'),
                    title: getValue('title'),
                    description: getValue('description'),
                    locality_text: getValue('locality_text'),
                    street_name: getValue('street_name'),
                    latitude: getValue('latitude'),
                    longitude: getValue('longitude'),
                    use_ai: consent instanceof HTMLInputElement && consent.checked,
                }),
            });

            if (!response.ok) throw new Error('duplicate_check_failed');
            const payload = await response.json();
            if (startedFingerprint !== fingerprint()) {
                setChecking(false);
                return;
            }

            checkToken.value = payload.check_token;
            checkedFingerprint = startedFingerprint;
            suggestions = Array.isArray(payload.suggestions) ? payload.suggestions : [];

            if (status instanceof HTMLElement) {
                const aiUnavailable = payload.ai_status === 'unavailable' && typeof payload.status_message === 'string';
                status.hidden = !aiUnavailable;
                status.textContent = aiUnavailable ? payload.status_message : '';
            }

            if (suggestions.length > 0) {
                setChecking(false);
                openWarning();
                return;
            }

            continueSubmission();
        } catch {
            if (status instanceof HTMLElement) {
                status.hidden = false;
                status.textContent = form.dataset.suggestionsError ?? '';
            }
            if (retryButton instanceof HTMLButtonElement) retryButton.hidden = false;
            setChecking(false);
        }
    };

    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;

        if (bypassCheck) {
            bypassCheck = false;
            submitting = true;
            event.preventDefault();
            submitButtons.forEach((button) => {
                button.disabled = true;
            });
            form.dispatchEvent(new CustomEvent('report-submit-approved'));
            return;
        }

        if (submitting) {
            event.preventDefault();
            return;
        }

        submitter = event.submitter instanceof HTMLElement ? event.submitter : null;

        if (checking) {
            event.preventDefault();
            return;
        }

        if (checkToken instanceof HTMLInputElement && checkToken.value && checkedFingerprint === fingerprint()) {
            if (suggestions.length > 0 && warningAcknowledged instanceof HTMLInputElement && warningAcknowledged.value !== '1') {
                event.preventDefault();
                openWarning();
            } else {
                submitting = true;
                event.preventDefault();
                submitButtons.forEach((button) => {
                    button.disabled = true;
                });
                form.dispatchEvent(new CustomEvent('report-submit-approved'));
            }
            return;
        }

        event.preventDefault();
        if (warningAcknowledged instanceof HTMLInputElement) warningAcknowledged.value = '0';
        requestCheck();
    });

    fingerprintFields.forEach((name) => {
        const field = form.elements.namedItem(name);
        field?.addEventListener('input', () => {
            if (checkedFingerprint === fingerprint()) return;
            if (checkToken instanceof HTMLInputElement) checkToken.value = '';
            if (warningAcknowledged instanceof HTMLInputElement) warningAcknowledged.value = '0';
            checkedFingerprint = null;
            suggestions = [];
            if (status instanceof HTMLElement) status.hidden = true;
            if (dialog instanceof HTMLDialogElement && dialog.open) dialog.close();
        });
        field?.addEventListener('change', () => {
            if (checkedFingerprint === fingerprint()) return;
            if (checkToken instanceof HTMLInputElement) checkToken.value = '';
            if (warningAcknowledged instanceof HTMLInputElement) warningAcknowledged.value = '0';
            checkedFingerprint = null;
            suggestions = [];
            if (status instanceof HTMLElement) status.hidden = true;
            if (dialog instanceof HTMLDialogElement && dialog.open) dialog.close();
        });
    });

    submitAnywayButton?.addEventListener('click', continueSubmission);
    continueEditingButton?.addEventListener('click', () => {
        if (dialog instanceof HTMLDialogElement && dialog.open) dialog.close();
    });
    retryButton?.addEventListener('click', requestCheck);
}
