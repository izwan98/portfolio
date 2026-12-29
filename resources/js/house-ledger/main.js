// Small enhancement for the Month page. Everything also works as plain form posts without it.
// Forms marked data-live are sent with fetch and the #page block is swapped in place,
// so ticking a line does not reload the page or lose the scroll position.

let queue = Promise.resolve();
let waiting = 0;
const autosaves = new Map(); // form -> timer

function submitLive(form, submitter) {
    clearTimeout(autosaves.get(form)); // this submit already carries the edited amount
    autosaves.delete(form);

    const body = new FormData(form);
    if (submitter?.name) body.set(submitter.name, submitter.value);
    form.setAttribute('aria-busy', 'true');

    waiting++;
    queue = queue.then(() => send(form.action, body)); // one at a time, in order
}

async function send(url, body) {
    try {
        const response = await fetch(url, {
            method: 'POST',
            body,
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
            credentials: 'same-origin',
        });
        const html = await response.text();
        const next = new DOMParser().parseFromString(html, 'text/html').querySelector('#page');

        if (!response.ok || !next) throw new Error('Unexpected response');

        waiting--;
        if (waiting === 0) swap(next); // a later response is on its way otherwise
    } catch {
        window.location.reload(); // session expired or server error: show the real page
    }
}

const liveForm = (page, action) => [...page.querySelectorAll('form[data-live]')].find((form) => form.action === action);

// Replace the page but keep what is being typed, the focus and any open notes.
function swap(next) {
    const page = document.querySelector('#page');
    const drafts = [...page.querySelectorAll('form[data-live] input:not([type=hidden])')]
        .filter((input) => input === document.activeElement || (input.value !== input.defaultValue && !input.form.ariaBusy))
        .map((input) => ({ action: input.form.action, name: input.name, value: input.value, edited: input.value !== input.defaultValue, focused: input === document.activeElement }));
    const open = [...page.querySelectorAll('form[data-live] details[open]')].map((details) => details.closest('form').action);

    page.replaceWith(next);

    open.forEach((action) => liveForm(next, action)?.querySelector('details')?.setAttribute('open', ''));
    drafts.forEach(({ action, name, value, edited, focused }) => {
        const input = liveForm(next, action)?.elements[name];
        if (!input) return;
        if (edited) input.value = value;
        if (focused) input.focus({ preventScroll: true });
    });
}

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form');

    if (form?.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }

    if (!form?.matches('[data-live]')) return;

    event.preventDefault();
    submitLive(form, event.submitter);
});

// Save an amount shortly after the field is left. The short wait lets a tap on the tick
// go through as one save instead of the page being swapped under the finger.
document.addEventListener('change', (event) => {
    if (!event.target.matches('form[data-live] input[data-autosave]')) return;

    const form = event.target.form;
    clearTimeout(autosaves.get(form));
    autosaves.set(form, setTimeout(() => {
        if (form.isConnected) form.requestSubmit(form.querySelector('button[data-save]'));
    }, 300));
});
