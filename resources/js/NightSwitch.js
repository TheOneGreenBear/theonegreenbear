// Night vision: the switch in the navbar. Going dark, the bear swallows the colour and the light of the
// page; going light, it lets them out again. NightVision.js applies the saved choice on the next page.
// Styles are in night.css.

const KEY = 'night-vision';
const PAPER = { day: '#d8dad1', night: '#0a0f0b' };
const DURATION = 1500;
const MAX_SPARKS = 320;

const html = document.documentElement;
const switches = () => document.querySelectorAll('[data-night-switch]');

let running; // The change being shown right now.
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

const inView = ({ width, height, top, left, bottom, right }) =>
    width > 0 && height > 0 && bottom > 0 && right > 0 && top < window.innerHeight && left < window.innerWidth;

/** The biggest bear that nothing covers. There is always the one in the navbar. */
function hungryBear() {
    const area = (bear) => bear.offsetWidth * bear.offsetHeight;

    return [...document.querySelectorAll('[data-bear]')]
        .filter((bear) => {
            const box = bear.getBoundingClientRect();
            const [x, y] = [box.left + box.width / 2, box.top + box.height / 2];

            return inView(box) && document.elementFromPoint(x, y) === bear;
        })
        .sort((a, b) => area(b) - area(a))[0];
}

/** Where the colour on the page is: a spot and a colour for each spark, picked from what is in view. */
function colourOnThePage() {
    const see = (colour) => colour !== 'transparent' && !/[,/] ?0\)$/.test(colour);
    const spots = [...document.querySelectorAll('h1, h2, h3, a, button, img, time, [class*=azuki], [class*=bg-ink], [class*=bg-heat]')]
        .map((element) => [element, element.getBoundingClientRect()])
        .filter(([element, box]) => inView(box) && box.height < window.innerHeight * 0.8 && element.checkVisibility?.({ visibilityProperty: true }) !== false)
        .slice(0, 160)
        .map(([element, box]) => {
            const { backgroundColor, color } = getComputedStyle(element);

            return { box, colour: see(backgroundColor) ? backgroundColor : color };
        });
    const accent = getComputedStyle(html).getPropertyValue('--color-azuki');

    return Array.from({ length: Math.min(MAX_SPARKS, 60 + spots.length * 4) }, (_, i) => {
        const spot = spots[i % (spots.length || 1)];

        // Some come from the empty space in between.
        if (!spot || i % 5 === 0) return { x: Math.random() * window.innerWidth, y: Math.random() * window.innerHeight, colour: accent };

        return { x: spot.box.left + Math.random() * spot.box.width, y: spot.box.top + Math.random() * spot.box.height, colour: spot.colour };
    });
}

/** Square sparks that spiral into the bear, or out of it. Returns the canvas they are drawn on. */
function sparks(colours, { x, y, reach, inwards }) {
    const canvas = document.createElement('canvas');
    canvas.className = 'night-sparks';
    canvas.setAttribute('aria-hidden', 'true');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;

    const pen = canvas.getContext('2d');
    const all = colours.map((spark) => {
        const distance = Math.hypot(spark.x - x, spark.y - y);
        // Going in, each one lets go as the colour drains away from its spot, so the furthest go first.
        const wait = inwards ? 0.4 * (1 - distance / reach) + 0.06 * Math.random() : 0.16 + 0.12 * Math.random();

        return { colour: spark.colour, distance, wait, angle: Math.atan2(spark.y - y, spark.x - x), size: 2 + Math.random() * 5, turn: 0.5 + Math.random() * 0.9, time: 0.35 + Math.random() * 0.12 };
    });

    let start;
    const frame = (now) => {
        start ??= now;
        const progress = (now - start) / DURATION;
        pen.clearRect(0, 0, canvas.width, canvas.height);

        all.forEach((spark) => {
            const along = (progress - spark.wait) / spark.time;
            if (along <= 0 || along >= 1) return;

            // Falling in gets faster and faster; being thrown out slows down.
            const away = inwards ? 1 - along ** 3 : 1 - (1 - along) ** 3;
            const angle = spark.angle + spark.turn * (1 - away);
            const size = spark.size * (inwards ? 0.4 + 0.6 * away : 1);

            pen.globalAlpha = inwards ? Math.min(1, along * 5) : 1 - along ** 2;
            pen.fillStyle = spark.colour;
            pen.fillRect(x + Math.cos(angle) * spark.distance * away - size / 2, y + Math.sin(angle) * spark.distance * away - size / 2, size, size);
        });

        if (progress < 1 && canvas.isConnected) requestAnimationFrame(frame);
    };
    requestAnimationFrame(frame);

    return canvas;
}

export function switchNight() {
    const night = !chosen(); // Not what the page looks like: it may still be on its way there.
    remember(night);

    // A second click while the bear is still busy: be done with the first at once.
    running?.skipTransition();

    const bear = hungryBear();
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!document.startViewTransition || calm || !bear) return apply();

    const box = bear.getBoundingClientRect();
    const [x, y] = [box.left + box.width / 2, box.top + box.height * 0.72]; // About where its mouth is.
    const reach = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));
    // The colours of the day either way: going light, they are not on the page until it has changed.
    let colours = night ? colourOnThePage() : [];
    let effects = [];

    html.style.setProperty('--bear-x', `${x}px`);
    html.style.setProperty('--bear-y', `${y}px`);
    html.style.setProperty('--reach', `${reach}px`);
    html.style.setProperty('--swallow', `${DURATION}ms`);
    html.classList.remove('is-absorbing', 'is-releasing');
    html.classList.add('is-switching', night ? 'is-absorbing' : 'is-releasing');
    bear.style.viewTransitionName = 'the-bear';

    const change = document.startViewTransition(() => {
        apply();
        if (!night) colours = colourOnThePage();
        const drain = document.createElement('div');
        drain.className = 'night-drain';
        effects = [drain, sparks(colours, { x, y, reach, inwards: night })];
        document.body.append(...effects);
    });
    running = change;

    change.ready.catch(() => {}); // Skipped, or the tab is hidden: the change itself still happens.
    change.finished.finally(() => {
        effects.forEach((effect) => effect.remove());
        if (running !== change) return;

        running = undefined;
        bear.style.viewTransitionName = '';
        html.classList.remove('is-switching', 'is-absorbing', 'is-releasing');
        ['--bear-x', '--bear-y', '--reach', '--swallow'].forEach((name) => html.style.removeProperty(name));
    });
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
