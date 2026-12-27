import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

const submittingForms = new Map();

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;

    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    const submitter = event.submitter;
    if (!(submitter instanceof HTMLButtonElement) && !(submitter instanceof HTMLInputElement)) return;

    // Wait for other submit handlers, including confirmation dialogs, to finish.
    window.setTimeout(() => {
        if (event.defaultPrevented || !form.isConnected) return;

        submittingForms.set(form, {
            submitter,
            content: submitter instanceof HTMLButtonElement ? [...submitter.childNodes].map(node => node.cloneNode(true)) : submitter.value,
            wasDisabled: submitter.disabled,
        });
        form.dataset.submitting = 'true';
        form.setAttribute('aria-busy', 'true');
        submitter.setAttribute('aria-busy', 'true');
        submitter.disabled = true;

        const label = submitter.dataset.loadingText || document.documentElement.dataset.loadingLabel || 'جارٍ الإرسال…';
        if (submitter instanceof HTMLButtonElement) {
            submitter.classList.add('is-submitting');
            const spinner = document.createElement('span');
            spinner.className = 'submit-spinner';
            spinner.setAttribute('aria-hidden', 'true');
            submitter.replaceChildren(spinner, document.createTextNode(label));
        } else {
            submitter.value = label;
        }
    }, 0);
});

window.addEventListener('pageshow', () => {
    for (const [form, state] of submittingForms) {
        delete form.dataset.submitting;
        form.removeAttribute('aria-busy');
        state.submitter.removeAttribute('aria-busy');
        state.submitter.disabled = state.wasDisabled;
        state.submitter.classList.remove('is-submitting');
        if (state.submitter instanceof HTMLButtonElement) state.submitter.replaceChildren(...state.content);
        else state.submitter.value = state.content;
    }
    submittingForms.clear();
});
