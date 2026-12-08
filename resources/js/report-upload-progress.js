export const submitReportWithProgress = (form) => {
    const progress = form.querySelector('[data-upload-progress]');
    const meter = form.querySelector('[data-upload-progress-meter]');
    const errorContainer = form.querySelector('[data-upload-errors]');
    const submitButtons = [...form.querySelectorAll('button[type="submit"]')];
    const request = new XMLHttpRequest();

    if (progress instanceof HTMLElement) progress.hidden = false;
    if (meter instanceof HTMLProgressElement) {
        meter.max = 100;
        meter.value = 0;
    }
    if (errorContainer instanceof HTMLElement) {
        errorContainer.replaceChildren();
        errorContainer.hidden = true;
    }

    const enableForm = () => {
        submitButtons.forEach((button) => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        });
        if (progress instanceof HTMLElement) progress.hidden = true;
    };

    const showFailure = (messages) => {
        enableForm();
        if (!(errorContainer instanceof HTMLElement)) return;

        const heading = document.createElement('p');
        heading.textContent = form.dataset.uploadFailed ?? '';
        const list = document.createElement('ul');
        messages.forEach((message) => {
            const item = document.createElement('li');
            item.textContent = message;
            list.append(item);
        });
        errorContainer.replaceChildren(heading, list);
        errorContainer.hidden = false;
        errorContainer.focus();
    };

    request.open(form.method || 'POST', form.action);
    request.setRequestHeader('Accept', 'application/json');
    request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

    request.upload.addEventListener('progress', (event) => {
        if (!(meter instanceof HTMLProgressElement)) return;
        if (!event.lengthComputable || event.total <= 0) {
            meter.removeAttribute('value');
            return;
        }

        meter.max = 100;
        meter.value = Math.min(100, Math.round((event.loaded / event.total) * 100));
    });

    request.addEventListener('load', () => {
        let payload = null;
        try {
            payload = JSON.parse(request.responseText);
        } catch {
            payload = null;
        }

        if (request.status >= 200 && request.status < 300 && typeof payload?.redirect === 'string') {
            const destination = new URL(payload.redirect, window.location.href);
            if (destination.origin === window.location.origin) {
                window.location.assign(destination.href);
                return;
            }
        }

        if (request.status === 422 && payload?.errors && typeof payload.errors === 'object') {
            const messages = Object.values(payload.errors).flat().filter((message) => typeof message === 'string');
            showFailure(messages.length > 0 ? messages : [form.dataset.uploadFailed ?? '']);
            form.dispatchEvent(new CustomEvent('report-upload-validation-error', {
                detail: { fields: Object.keys(payload.errors) },
            }));
            return;
        }

        showFailure([form.dataset.uploadFailed ?? '']);
    });

    request.addEventListener('error', () => showFailure([form.dataset.uploadFailed ?? '']));
    request.addEventListener('abort', () => showFailure([form.dataset.uploadFailed ?? '']));

    submitButtons.forEach((button) => {
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
    });

    request.send(new FormData(form));
};
