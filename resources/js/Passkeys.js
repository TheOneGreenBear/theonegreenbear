// Passkeys: getting in with a fingerprint, a face or a security key instead of a password. Markup in
// components/passkey-button (log in, confirm it's you) and livewire/settings/passkeys (add one).
// The library that talks to the browser is only fetched on pages that use it.

const library = () => import('@laravel/passkeys');

const routesOf = ({ dataset }) => ({ options: dataset.passkeyOptions, submit: dataset.passkeySubmit });

/** What to tell the visitor when it didn't work. */
function explain(error) {
    if (error.name === 'UserCancelledError') return 'No passkey was used. Try again whenever you like.';
    if (error.name === 'PasskeyExistsError') return 'This device already has a passkey for your account.';
    if (error.status === 419) return 'This page was open for too long. Reload it and try again.';
    if (error.status === 429) return 'That was a lot of tries. Wait a minute and try again.';
    if (error.status === 422) return error.message;

    return 'That did not work. Reload the page and try again.';
}

/** Run one passkey action, with the button switched off meanwhile and any problem explained below it. */
async function attempt(area, action) {
    const button = area.querySelector('button');
    const message = area.querySelector('[data-passkey-message]');
    message.textContent = '';
    button.disabled = true;

    try {
        return await action((await library()).Passkeys);
    } catch (error) {
        // Adding a passkey needs a recent password check; the page itself asks for it again.
        if (error.status === 423) location.reload();
        message.textContent = explain(error);
    } finally {
        button.disabled = false;
    }
}

const remember = () => new FormData(document.querySelector('form')).has('remember');

document.addEventListener('click', async (event) => {
    const button = event.target.closest('button[data-passkey-options]');
    if (!button) return;

    const answer = await attempt(button.closest('[data-passkey-area]'), (Passkeys) => Passkeys.verify({ routes: routesOf(button), remember }));
    if (answer) location.assign(answer.redirect);
});

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('form[data-passkey-options]');
    if (!form) return;

    event.preventDefault();
    const added = await attempt(form, (Passkeys) => Passkeys.register({ name: form.elements.name.value, routes: routesOf(form) }));
    if (added) location.reload();
});

/** Show the buttons where passkeys work, and let the login page offer one from its email field. */
function prepare() {
    if (!window.PublicKeyCredential) return;

    document.querySelectorAll('[data-passkey-area]').forEach((area) => { area.hidden = false; });

    const button = document.querySelector('[data-passkey-autofill]:not([data-offered])');
    if (!button) return;

    button.dataset.offered = '';
    library()
        .then(({ Passkeys }) => Passkeys.autofill({ routes: routesOf(button), remember }))
        .then((answer) => answer && location.assign(answer.redirect))
        .catch((error) => { button.closest('[data-passkey-area]').querySelector('[data-passkey-message]').textContent = explain(error); });
}

document.addEventListener('DOMContentLoaded', prepare);
document.addEventListener('livewire:navigated', prepare);
