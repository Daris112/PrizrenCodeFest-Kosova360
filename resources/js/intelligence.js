const chats = document.querySelectorAll('[data-intelligence-chat]');
const failedMessages = new WeakMap();

const element = (name, className, text = '') => {
    const node = document.createElement(name);
    if (className) node.className = className;
    if (text) node.textContent = text;
    return node;
};

const parsedData = (value) => {
    try {
        return JSON.parse(value || '[]');
    } catch {
        return [];
    }
};

const renderMessage = (chat, role, content) => {
    const transcript = chat.querySelector('[data-intelligence-transcript]');
    const empty = chat.querySelector('[data-intelligence-empty]');
    if (empty instanceof HTMLElement) empty.remove();
    const message = element('article', `pc-intelligence-message pc-intelligence-message--${role === 'user' ? 'user' : 'assistant'}`);
    message.append(element('span', 'pc-intelligence-message-author', role === 'user' ? chat.dataset.copyYou : chat.dataset.copyAssistant));
    message.append(element('p', '', content));
    const timestamp = element('time', '', new Intl.DateTimeFormat(undefined, { hour: '2-digit', minute: '2-digit' }).format(new Date()));
    timestamp.dateTime = new Date().toISOString();
    message.append(timestamp);
    transcript.append(message);
    transcript.scrollTop = transcript.scrollHeight;
    return message;
};

const renderRequestError = (chat, message, retryable, retryAfter, retry) => {
    const transcript = chat.querySelector('[data-intelligence-transcript]');
    const error = element('article', 'pc-intelligence-error', message);
    error.setAttribute('role', 'alert');

    if (retryable) {
        const button = element('button', 'pc-intelligence-error-retry', chat.dataset.copyRetry);
        button.type = 'button';
        button.addEventListener('click', retry);
        if (retryAfter > 0) {
            button.disabled = true;
            window.setTimeout(() => {
                button.disabled = false;
            }, retryAfter * 1000);
        }
        error.append(button);
    }

    transcript.append(error);
    transcript.scrollTop = transcript.scrollHeight;

    return error;
};

const renderLinks = (message, links) => {
    if (!Array.isArray(links) || links.length === 0) return;
    const linkList = element('div', 'pc-intelligence-links');
    links.forEach((item) => {
        if (typeof item?.url !== 'string' || typeof item?.label !== 'string') return;
        const link = element('a', '', item.label);
        link.href = item.url;
        linkList.append(link);
    });
    if (linkList.childElementCount) message.append(linkList);
};

const makeLabel = (text, control, wide = false) => {
    const label = element('label', wide ? 'pc-intelligence-wide' : '', text);
    label.append(control);
    return label;
};

const renderDraft = (chat, draft, options = {}) => {
    if (!draft || typeof draft !== 'object') return;
    const categories = Array.isArray(options.categories) && options.categories.length > 0
        ? options.categories
        : parsedData(chat.dataset.categories);
    const municipalities = Array.isArray(options.municipalities) && options.municipalities.length > 0
        ? options.municipalities
        : parsedData(chat.dataset.municipalities);
    if (!Array.isArray(categories) || !Array.isArray(municipalities)) return;

    const card = element('section', 'pc-intelligence-draft');
    card.append(element('h3', '', chat.dataset.copyDraftTitle));
    card.append(element('p', '', chat.dataset.copyDraftNotice));
    const form = element('form', 'pc-intelligence-draft-fields');
    form.method = 'POST';
    form.action = chat.dataset.handoffUrl;
    const token = document.createElement('input');
    token.type = 'hidden';
    token.name = '_token';
    token.value = chat.dataset.csrf;
    form.append(token);

    const categorySelect = document.createElement('select');
    categorySelect.name = 'community_category_id';
    categorySelect.required = true;
    categories.forEach((category) => {
        const option = element('option', '', category.name);
        option.value = String(category.id);
        option.dataset.slug = category.slug;
        option.selected = Number(category.id) === Number(draft.community_category_id);
        categorySelect.append(option);
    });
    form.append(makeLabel(chat.dataset.copyCategory, categorySelect));

    const subcategorySelect = document.createElement('select');
    subcategorySelect.name = 'community_subcategory';
    subcategorySelect.required = true;
    form.append(makeLabel(chat.dataset.copySubcategory, subcategorySelect));

    const municipalitySelect = document.createElement('select');
    municipalitySelect.name = 'municipality_id';
    municipalitySelect.required = true;
    municipalitySelect.append(new Option(chat.dataset.copyChooseMunicipality, ''));
    municipalities.forEach((municipality) => {
        const option = new Option(municipality.name, String(municipality.id));
        option.selected = Number(municipality.id) === Number(chat.dataset.defaultMunicipality);
        municipalitySelect.append(option);
    });
    form.append(makeLabel(chat.dataset.copyMunicipality, municipalitySelect));

    const locality = document.createElement('input');
    locality.type = 'text';
    locality.name = 'locality_text';
    locality.maxLength = 160;
    locality.value = typeof draft.locality_text === 'string' ? draft.locality_text : '';
    form.append(makeLabel(chat.dataset.copyLocality, locality));

    const title = document.createElement('input');
    title.type = 'text';
    title.name = 'title';
    title.required = true;
    title.maxLength = 120;
    title.value = typeof draft.title === 'string' ? draft.title : '';
    form.append(makeLabel(chat.dataset.copyTitle, title, true));

    const description = document.createElement('textarea');
    description.name = 'description';
    description.required = true;
    description.minLength = 20;
    description.maxLength = 10000;
    description.value = typeof draft.description === 'string' ? draft.description : '';
    form.append(makeLabel(chat.dataset.copyDescription, description, true));

    const detailInputs = element('div', 'pc-intelligence-draft-fields pc-intelligence-detail-fields pc-intelligence-wide');
    const detailFields = new Map();
    const buildDetailInputs = (preferredValues = {}) => {
        detailInputs.replaceChildren();
        detailFields.clear();
        const selectedCategory = categories.find((category) => Number(category.id) === Number(categorySelect.value));
        (selectedCategory?.detail_fields ?? []).forEach((field) => {
            const label = field.replaceAll('_', ' ');
            let control;
            if (['road_blocked', 'problem_ongoing', 'nearby_properties_affected', 'area_accessible', 'safety_concern'].includes(field)) {
                control = document.createElement('select');
                control.append(new Option('—', ''), new Option('Yes', '1'), new Option('No', '0'));
            } else {
                control = document.createElement('input');
                control.type = field === 'affected_lights_count' ? 'number' : 'text';
                control.maxLength = field === 'animal_safety_concern' ? 1000 : 500;
            }
            control.name = `category_details[${field}]`;
            const value = preferredValues[field];
            if (typeof value === 'boolean') control.value = value ? '1' : '0';
            else if (value !== undefined && value !== null) control.value = String(value);
            detailFields.set(field, control);
            detailInputs.append(makeLabel(label, control));
        });
    };
    buildDetailInputs(draft.category_details ?? {});
    form.append(detailInputs);
    let initialCategoryChange = true;
    categorySelect.addEventListener('change', () => {
        const category = categories.find((item) => Number(item.id) === Number(categorySelect.value));
        const previousSubcategory = subcategorySelect.value;
        subcategorySelect.replaceChildren();
        (category?.subcategories ?? []).forEach((subcategory) => {
            const option = new Option(subcategory.name, subcategory.key);
            subcategorySelect.append(option);
        });
        if ((category?.subcategories ?? []).some((item) => item.key === previousSubcategory)) {
            subcategorySelect.value = previousSubcategory;
        }
        buildDetailInputs(initialCategoryChange ? (draft.category_details ?? {}) : {});
        initialCategoryChange = false;
    });
    categorySelect.dispatchEvent(new Event('change'));
    subcategorySelect.value = draft.community_subcategory ?? '';

    if (Array.isArray(draft.missing_information) && draft.missing_information.length > 0) {
        const missing = element('p', 'pc-intelligence-missing', `${chat.dataset.copyMissing}: ${draft.missing_information.join(' · ')}`);
        card.append(missing);
    }

    const submit = element('button', 'pc-intelligence-handoff', chat.dataset.copyHandoff);
    submit.type = 'submit';
    form.append(submit);
    card.append(form);

    if (document.body.dataset.authenticated !== 'true') {
        const loginNote = element('p', 'pc-intelligence-status', chat.dataset.copyHandoffLogin);
        const login = element('a', '', ' ');
        login.href = document.body.dataset.loginUrl ?? '/login';
        login.textContent = 'Login';
        loginNote.append(login);
        submit.disabled = true;
        card.append(loginNote);
    }

    const transcript = chat.querySelector('[data-intelligence-transcript]');
    transcript.append(card);
    transcript.scrollTop = transcript.scrollHeight;
};

const sendMessage = async (chat, text, requestId = crypto.randomUUID()) => {
    const message = text.trim();
    if (!message || chat.dataset.busy === 'true' || chat.dataset.available !== 'true') return;
    const input = chat.querySelector('[data-intelligence-input]');
    const sendButton = chat.querySelector('[data-intelligence-send]');
    const status = chat.querySelector('[data-intelligence-status]');
    const transcript = chat.querySelector('[data-intelligence-transcript]');

    const previousFailure = failedMessages.get(chat);
    let userMessage;
    if (previousFailure?.message === message) {
        userMessage = previousFailure.userMessage;
        previousFailure.errorMessage.remove();
    } else {
        if (previousFailure) {
            previousFailure.userMessage.remove();
            previousFailure.errorMessage.remove();
        }
        userMessage = renderMessage(chat, 'user', message);
    }
    failedMessages.delete(chat);
    chat.dataset.busy = 'true';
    sendButton.disabled = true;
    status.textContent = chat.dataset.copyTyping;
    const typing = element('div', 'pc-intelligence-typing', chat.dataset.copyTyping);
    typing.setAttribute('role', 'status');
    transcript.append(typing);
    const requestBody = JSON.stringify({ message, request_id: requestId });

    try {
        const response = await fetch(chat.dataset.sendUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': chat.dataset.csrf,
            },
            body: requestBody,
        });
        let payload;
        try {
            payload = await response.json();
        } catch {
            throw {
                assistantRequestFailure: true,
                message: chat.dataset.copyError,
                retryable: response.status === 408 || response.status === 429 || response.status >= 500,
                retryAfter: Number(response.headers.get('Retry-After')) || 0,
            };
        }
        typing.remove();
        status.textContent = '';
        if (!response.ok || payload?.success !== true) {
            const failure = payload?.error ?? {};
            const retryAfterValue = failure.retry_after ?? response.headers.get('Retry-After');
            const retryAfter = Number.isFinite(Number(retryAfterValue)) ? Math.max(0, Number(retryAfterValue)) : 0;
            throw {
                assistantRequestFailure: true,
                message: typeof failure.message === 'string'
                    ? failure.message
                    : (typeof payload?.message === 'string' ? payload.message : chat.dataset.copyError),
                retryable: typeof failure.retryable === 'boolean'
                    ? failure.retryable
                    : response.status === 429 || response.status >= 500,
                retryAfter,
            };
        }
        if (typeof payload.message !== 'string' || payload.message.trim() === '') {
            throw { assistantRequestFailure: true, message: chat.dataset.copyError, retryable: false, retryAfter: 0 };
        }

        const assistantMessage = renderMessage(chat, 'assistant', payload.message);
        renderLinks(assistantMessage, payload.links);
        renderDraft(chat, payload.draft, payload.options ?? {});
        if (input.value.trim() === message) input.value = '';
    } catch (error) {
        typing.remove();
        status.textContent = '';
        const failure = error?.assistantRequestFailure
            ? error
            : { message: chat.dataset.copyError, retryable: true, retryAfter: 0 };
        const errorMessage = renderRequestError(
            chat,
            failure.message,
            failure.retryable,
            failure.retryAfter,
            () => sendMessage(chat, message, crypto.randomUUID()),
        );
        failedMessages.set(chat, { message, userMessage, errorMessage });
    } finally {
        chat.dataset.busy = 'false';
        sendButton.disabled = chat.dataset.available !== 'true';
        if (input instanceof HTMLTextAreaElement) input.focus();
    }
};

chats.forEach((chat) => {
    const form = chat.querySelector('[data-intelligence-form]');
    const input = chat.querySelector('[data-intelligence-input]');
    const status = chat.querySelector('[data-intelligence-status]');
    const sendButton = chat.querySelector('[data-intelligence-send]');
    if (sendButton instanceof HTMLButtonElement) sendButton.disabled = chat.dataset.available !== 'true';

    if (chat.dataset.available !== 'true') {
        if (sendButton instanceof HTMLButtonElement) sendButton.disabled = true;
        if (status instanceof HTMLElement) status.textContent = chat.dataset.copyUnavailable;
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        sendMessage(chat, input.value);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    chat.querySelectorAll('[data-intelligence-suggestion]').forEach((suggestion) => {
        suggestion.addEventListener('click', () => sendMessage(chat, suggestion.dataset.intelligenceSuggestion ?? ''));
    });

    chat.querySelector('[data-intelligence-reset]')?.addEventListener('click', async () => {
        if (!window.confirm(chat.dataset.copyClearConfirm)) return;
        try {
            await fetch(chat.dataset.clearUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': chat.dataset.csrf },
            });
            window.location.reload();
        } catch {
            status.textContent = chat.dataset.copyError;
        }
    });
});

document.querySelectorAll('[data-intelligence-widget]').forEach((widget) => {
    const openButton = widget.querySelector('[data-intelligence-open]');
    const closeButton = widget.querySelector('[data-intelligence-close]');
    const panel = widget.querySelector('[data-intelligence-panel]');
    openButton?.addEventListener('click', () => {
        panel.hidden = false;
        openButton.setAttribute('aria-expanded', 'true');
        widget.querySelector('[data-intelligence-input]')?.focus();
    });
    closeButton?.addEventListener('click', () => {
        panel.hidden = true;
        openButton.setAttribute('aria-expanded', 'false');
        openButton.focus();
    });
});
