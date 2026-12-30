// Hidden jokes that can go on a visitor's file. When one is found, a slip under the navbar offers to put
// it there; nothing is sent before they press the button. Markup in components/discoveries, and what
// each one is called stays on the server (App\Services\Clearance) until it has been found.

const thePlace = () => document.querySelector('[data-discoveries]');
const openSlip = () => document.querySelector('.discovery-slip');

const waiting = []; // Found while another slip was still open.
let told = false; // Logged-out visitors hear it once per page.

/** The bear has to go back down, and the light has to settle, before the paperwork starts. */
function afterTheJoke(paperwork) {
    const isOn = document.querySelector('.bear-peek, .is-glitching, .is-switching');
    setTimeout(() => (isOn ? afterTheJoke(paperwork) : paperwork()), 250);
}

/** Someone found the joke with this name. */
export function found(name) {
    afterTheJoke(() => {
        const place = thePlace();
        if (!place) return;

        const { discoveries: canBeFiled, onFile = '' } = place.dataset;
        if (canBeFiled ? onFile.split(' ').includes(name) : told) return;

        // Taking the car apart is no secret word. Don't stop anyone working on one to talk about accounts.
        if (!canBeFiled && name === 'bolts') return;

        told = true;
        const slip = openSlip();

        // One that is done with can go. One that hasn't been answered yet goes first.
        if (slip?.querySelector('[data-discovery-form]')) {
            if (slip.dataset.name !== name && !waiting.includes(name)) waiting.push(name);
            return;
        }

        slip?.remove();
        show(place, name);
    });
}

function show(place, name) {
    // The slip hangs from the navbar, so an open phone menu would push it off the screen.
    document.querySelector('[data-menu-toggle][aria-expanded=true]')?.click();

    const slip = place.querySelector('template').content.firstElementChild.cloneNode(true);
    slip.dataset.name = name;
    place.append(slip);
}

function close(slip) {
    slip.remove();
    if (waiting.length > 0) show(thePlace(), waiting.shift());
}

async function putOnFile(slip) {
    const place = slip.parentElement;
    const part = (name) => slip.querySelector(`[data-discovery-${name}]`);
    const button = part('form').querySelector('[type=submit]');
    // Only if they are still here: they may have gone on typing somewhere else in the meantime.
    const focus = (element) => [document.body, null].includes(document.activeElement) && element.focus({ preventScroll: true });
    button.disabled = true;
    button.blur();

    try {
        const response = await fetch(`${place.dataset.discoveries}/${slip.dataset.name}`, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: new FormData(part('form')),
        });
        if (!response.ok) throw new Error(`Putting it on file answered ${response.status}`);

        const entry = await response.json();
        place.dataset.onFile += ` ${slip.dataset.name}`;
        part('title').textContent = `On file: ${entry.name}`;
        part('text').textContent = entry.text;
        part('raised').textContent = entry.raised ?? '';
        part('raised').hidden = !entry.raised;
        part('form').remove();
        part('file').hidden = false;
        focus(part('file'));
    } catch {
        part('text').textContent = 'The bear dropped its pen. Reload the page and try again.';
        button.disabled = false;
        focus(button);
    }
}

document.addEventListener('submit', (event) => {
    if (!event.target.matches('[data-discovery-form]')) return;

    event.preventDefault();
    putOnFile(event.target.closest('.discovery-slip'));
});

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-discovery-close]')) close(event.target.closest('.discovery-slip'));

    // Already looking at the file? Then following the link would only scroll, and the entry stay a black bar.
    const link = event.target.closest('[data-discovery-file]');

    if (link && link.pathname === location.pathname && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
        event.preventDefault();
        history.replaceState(history.state, '', link.href);
        location.reload();
    }
});
