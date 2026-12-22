const dialog = document.querySelector('#registration');
const form = document.querySelector('#application-form');
const formError = document.querySelector('#application-error');
const submissionStatus = document.querySelector('#submission-status');
const success = document.querySelector('#application-success');
const submitButton = form.querySelector('button[type="submit"]');
const title = document.querySelector('#registration-title');
const position = document.querySelector('#position');
const viewFlag = 'CelestiaRegistrationShown=yes';
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
let previousFocus;
let autoTimer;
let busy = false;
let returningFromMobileMenu = false;

function rememberOpening() {
    const secure = window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = viewFlag + '; Path=/; SameSite=Lax' + secure;
}

function openRegistration(opener, selectedPosition) {
    window.clearTimeout(autoTimer);
    if (dialog.open) {
        return;
    }
    previousFocus = opener || document.activeElement;
    returningFromMobileMenu = previousFocus instanceof HTMLElement && previousFocus.matches('.mobile-apply');
    rememberOpening();
    if (selectedPosition && !busy) {
        position.value = selectedPosition;
        fieldError('position', '');
    }
    dialog.showModal();
    document.dispatchEvent(new Event('registration:open'));
    dialog.scrollTop = 0;
    title.focus({ preventScroll: true });
}

function closeRegistration() {
    if (dialog.classList.contains('is-closing')) {
        return;
    }
    if (reducedMotion.matches) {
        dialog.close();
        return;
    }
    dialog.classList.add('is-closing');
    window.setTimeout(() => dialog.close(), 195);
}

dialog.addEventListener('close', () => {
    dialog.classList.remove('is-closing');
    if (!success.hidden) {
        form.reset();
        form.hidden = false;
        success.hidden = true;
    }
    const homeApply = Array.from(document.querySelectorAll('[data-apply]')).find((button) => button.offsetParent !== null);
    const focusTarget = returningFromMobileMenu ? document.querySelector('.menu-toggle') : previousFocus;
    if (focusTarget instanceof HTMLElement && focusTarget !== document.body && focusTarget.offsetParent !== null) {
        focusTarget.focus({ preventScroll: true });
    } else {
        homeApply?.focus({ preventScroll: true });
    }
});

dialog.addEventListener('cancel', (event) => {
    event.preventDefault();
    closeRegistration();
});
let pressedBackdrop = false;
dialog.addEventListener('pointerdown', (event) => {
    pressedBackdrop = event.target === dialog;
});
dialog.addEventListener('click', (event) => {
    if (event.target.closest('[data-close]') || (event.target === dialog && pressedBackdrop)) {
        closeRegistration();
    }
    pressedBackdrop = false;
});

document.querySelectorAll('[data-apply]').forEach((button) => {
    button.addEventListener('click', () => openRegistration(button, button.dataset.position));
});
const alreadyShown = document.cookie.split(';').some((entry) => entry.trim() === viewFlag);
if (new URLSearchParams(window.location.search).get('apply') === '1') {
    openRegistration(null);
} else if (!alreadyShown) {
    autoTimer = window.setTimeout(() => {
        if (document.querySelector('.navigation.is-open')) {
            autoTimer = window.setTimeout(openRegistration, 5000);
        } else {
            openRegistration(null);
        }
    }, 4200);
}

function fieldError(name, message) {
    const field = form.elements.namedItem(name);
    const output = document.getElementById(name + '-error');
    if (!(field instanceof HTMLElement) || !output) {
        return;
    }
    if (message) {
        field.setAttribute('aria-invalid', 'true');
    } else {
        field.removeAttribute('aria-invalid');
    }
    output.textContent = message;
}

function showFormError(message) {
    formError.hidden = !message;
    formError.textContent = message;
}

function revealErrors(errors, message) {
    Object.entries(errors).forEach(([field, error]) => fieldError(field, error));
    showFormError(message);
    const first = form.querySelector('[aria-invalid="true"]');
    if (first && dialog.open) {
        first.focus({ preventScroll: true });
        first.scrollIntoView({ block: 'center', behavior: 'instant' });
    }
}

form.addEventListener('input', (event) => {
    if (event.target.name) {
        fieldError(event.target.name, '');
        showFormError('');
    }
});

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy) {
        return;
    }
    const errors = {};
    for (const field of form.querySelectorAll('[aria-describedby]')) {
        fieldError(field.name, '');
        if (field.required && (field.type === 'checkbox' ? !field.checked : !field.value.trim())) {
            errors[field.name] = field.name === 'consent' ? 'Consent is required to submit your application.' : 'This field is required.';
        } else if (field.validity.typeMismatch) {
            errors[field.name] = 'Enter a valid email address.';
        } else if (field.name === 'mobile' && !/^(?:(?:\+91|91|0))?[6-9]\d{9}$/.test(field.value.replace(/[\s()-]/g, ''))) {
            errors[field.name] = 'Enter a valid 10-digit Indian mobile number.';
        } else if (field.validity.tooLong) {
            errors[field.name] = 'Use at most ' + field.maxLength + ' characters.';
        }
    }
    if (Object.keys(errors).length > 0) {
        revealErrors(errors, 'Please review the highlighted fields.');
        return;
    }

    busy = true;
    const body = new URLSearchParams(new FormData(form));
    const fields = Array.from(form.querySelectorAll('input, select, textarea'));
    fields.forEach((field) => { field.disabled = true; });
    showFormError('');
    submitButton.disabled = true;
    submitButton.querySelector('span').textContent = 'Submitting…';
    submissionStatus.textContent = 'Submitting your application.';
    try {
        const response = await fetch(form.action, {
            method: 'POST', body, credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            signal: AbortSignal.timeout(30000),
        });
        const result = await response.json();
        if (response.status === 201 && /^CEL-[A-F0-9]{12}$/.test(result.applicationId)) {
            document.querySelector('#application-message').textContent = result.message;
            document.querySelector('#application-id').textContent = result.applicationId;
            form.hidden = true;
            success.hidden = false;
            if (dialog.open) {
                dialog.scrollTop = 0;
                success.querySelector('h3').focus({ preventScroll: true });
            }
        } else {
            fields.forEach((field) => { field.disabled = false; });
            revealErrors(result.errors || {}, result.message || 'Unable to submit your application. Please try again.');
        }
    } catch {
        showFormError('We could not confirm your submission. Please check your connection and try again.');
    } finally {
        busy = false;
        fields.forEach((field) => { field.disabled = false; });
        submitButton.disabled = false;
        submitButton.querySelector('span').textContent = 'Submit Application';
        submissionStatus.textContent = '';
    }
});

