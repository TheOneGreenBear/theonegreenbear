// Night vision: the switch in the navbar. NightVision.js applies the saved choice on the next page.
// Styles are in night.css.

const KEY = 'night-vision';
const PAPER = { day: '#d8dad1', night: '#0a0f0b' };

const html = document.documentElement;
const switches = () => document.querySelectorAll('[data-night-switch]');

let unsaved; // The choice, in a browser that won't keep it.

function chosen() {
    try {
        return (window.localStorage.getItem(KEY) ?? unsaved) === 'on';
    } catch {
        return unsaved === 'on';
    }
}

function remember(night) {
    unsaved = night ? 'on' : 'off';

    try {
        window.localStorage.setItem(KEY, unsaved);
    } catch {
        // It lasts until the next page, then.
    }
}

/** Show the saved choice. The admin area has no switch and is left alone. */
function apply() {
    const buttons = switches();
    if (buttons.length === 0) return;

    const night = chosen();
    html.classList.toggle('night', night);
    html.classList.toggle('dark', night);
    document.querySelector('meta[name=theme-color]')?.setAttribute('content', night ? PAPER.night : PAPER.day);
    buttons.forEach((button) => button.setAttribute('aria-pressed', String(night)));
}

export function switchNight() {
    remember(!chosen());
    apply();
}

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-night-switch]')) switchNight();
});

// Changed in another tab, or coming back to a page the browser had put aside before the change.
window.addEventListener('storage', (event) => {
    if (event.key === KEY || event.key === null) apply();
});
window.addEventListener('pageshow', (event) => {
    if (event.persisted) apply();
});

// Livewire swaps pages without a full load, and takes the classes off <html> when it does.
document.addEventListener('livewire:navigating', (event) => event.detail.onSwap(apply));
document.addEventListener('DOMContentLoaded', apply);
