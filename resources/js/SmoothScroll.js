// Smooth scrolling with Lenis (https://lenis.dev) for the framed scroll windows ([data-smooth-scroll]).
//
// The home page's sections ([data-scene]) also stack like scenes in a film edit: each one sticks
// when it reaches the top of the window and the next slides up over it, while the covered scene
// shrinks back, blurs and drains to grey, then fades into the dark. Headings marked [data-reveal]
// rise in as their scene arrives. Styles are under "Scenes" in app.css.
//
// On mouse and trackpad, one wheel step plays a whole cut to the next (or previous) scene, so the
// page never rests with a scene half covered. A scene taller than the window scrolls freely until
// its bottom edge, and the next step plays the cut from there.
//
// Lenis leaves touch scrolling native, and with reduced motion it stops smoothing and the scenes
// stay a plain page.

import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

// Feel. LERP is how much of the remaining distance each frame covers when scrolling freely: higher
// stops sooner (0.15 settles in about half a second; 1 would be no smoothing). A cut between scenes
// takes CUT_DURATION seconds, then wheel input is ignored until it has been quiet for CUT_QUIET ms,
// so the tail of a trackpad swipe can't run on into the next cut.
const LERP = 0.15;
const CUT_DURATION = 0.7;
const CUT_QUIET = 150;
const easeInOutCubic = (t) => (t < 0.5 ? 4 * t ** 3 : 1 - (-2 * t + 2) ** 3 / 2);

const instances = new Map();

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const clamp = (n) => Math.min(1, Math.max(0, n));

/** The Lenis instance driving a scroll window, if it has one (so others can scroll it smoothly too). */
export const lenisFor = (wrapper) => instances.get(wrapper);

/**
 * One wheel step = one cut. `getCuts` returns the scroll ranges where a scene slides over the one
 * before it ({ from, to }, one window tall each); between them is free scrolling inside tall scenes.
 */
function initCuts(lenis, getCuts) {
    let busy = false;
    let quietUntil = 0;

    const done = () => {
        busy = false;
        quietUntil = performance.now() + CUT_QUIET;
    };

    const play = (target, duration = CUT_DURATION) => {
        busy = true;
        lenis.scrollTo(target, { duration, easing: easeInOutCubic, lock: true, force: true, onComplete: done });
        // In case something else takes over the scroll before it finishes.
        setTimeout(() => busy && done(), duration * 1000 + 200);
    };

    // Runs before Lenis handles each wheel or touch event; returning false keeps Lenis out of it.
    lenis.options.virtualScroll = ({ deltaY, event }) => {
        if (event.type !== 'wheel' || event.ctrlKey || deltaY === 0) return true;
        if (event.target.closest?.('[data-lenis-prevent]')) return true;

        const stop = () => {
            if (event.cancelable) event.preventDefault();
            return false;
        };
        const now = performance.now();

        if (busy || now < quietUntil) {
            quietUntil = now + CUT_QUIET;
            return stop();
        }

        const cuts = getCuts();
        const at = lenis.targetScroll;

        if (deltaY > 0) {
            // In a cut (or at its start): play it to the end.
            const cut = cuts.find(({ from, to }) => at >= from - 1 && at < to - 1);
            if (cut) {
                play(cut.to);
                return stop();
            }

            // Scrolling freely inside a tall scene: stop at its bottom edge rather than drift into the
            // cut. (Reaching the edge always goes through play(), so the rest of the swipe is ignored
            // and only a new one starts the cut; hence the 2px margin.)
            const next = cuts.find(({ from }) => from > at);
            if (next && at + deltaY > next.from - 2) {
                play(next.from, 0.4);
                return stop();
            }
        } else {
            const cut = cuts.findLast(({ from, to }) => at <= to + 1 && at > from + 1);
            if (cut) {
                play(cut.from);
                return stop();
            }

            const previous = cuts.findLast(({ to }) => to < at);
            if (previous && at + deltaY < previous.to + 2) {
                play(previous.to, 0.4);
                return stop();
            }
        }

        return true;
    };
}

function initScenes(wrapper, lenis) {
    const scenes = [...wrapper.querySelectorAll('[data-scene]')];

    if (scenes.length === 0 || prefersReducedMotion()) return;

    wrapper.classList.add('scenes-on');

    const update = () => {
        const height = wrapper.clientHeight;
        const top = wrapper.getBoundingClientRect().top;

        scenes.forEach((scene, i) => {
            const next = scenes[i + 1];

            // How far the next scene has slid over this one (0 → 1), and how far this one has
            // arrived (reaching 1 when it's 70% of the way up the window).
            const cover = next ? clamp(1 - (next.getBoundingClientRect().top - top) / height) : 0;
            const enter = i === 0 ? 1 : clamp((height - (scene.getBoundingClientRect().top - top)) / (height * 0.7));

            scene.style.setProperty('--cover', cover.toFixed(3));
            scene.style.setProperty('--enter', enter.toFixed(3));
            scene.classList.toggle('is-covered', cover > 0.001);
            // Fully covered scenes stay stuck underneath; stop painting them.
            scene.classList.toggle('is-hidden', cover > 0.995);
        });
    };

    let cuts = [];

    const layout = () => {
        const height = wrapper.clientHeight;
        // The scenes run back to back from the top of the window's content. (Their offsetTop can't be
        // used: a stuck scene reports where it's stuck, not where it sits in the page.)
        let start = 0;

        cuts = [];

        scenes.forEach((scene, i) => {
            const sceneHeight = scene.offsetHeight;
            const end = start + sceneHeight;

            // A scene taller than the window sticks only once its bottom edge is in view, so all
            // of it can be read before the next one slides over.
            scene.style.setProperty('--scene-top', `${Math.min(0, height - sceneHeight)}px`);

            // The next scene slides over this one during the last window of scrolling before it.
            if (scenes[i + 1]) cuts.push({ from: Math.round(Math.max(start, end - height)), to: Math.round(end) });

            start = end;
        });

        update();
    };

    const resizeObserver = new ResizeObserver(layout);
    resizeObserver.observe(wrapper);
    scenes.forEach((scene) => resizeObserver.observe(scene));

    wrapper.addEventListener('scroll', update, { passive: true });
    layout();

    initCuts(lenis, () => cuts);
}

function init() {
    // Livewire page navigation swaps the page out: drop instances whose window has gone.
    instances.forEach((lenis, wrapper) => {
        if (!wrapper.isConnected) {
            lenis.destroy();
            instances.delete(wrapper);
        }
    });

    document.querySelectorAll('[data-smooth-scroll]').forEach((wrapper) => {
        if (instances.has(wrapper)) return;

        const lenis = new Lenis({
            wrapper,
            content: wrapper.firstElementChild,
            autoRaf: true,
            lerp: LERP,
            anchors: true,
            // Let inner scroll areas (the mobile menu, text areas) scroll on their own.
            allowNestedScroll: true,
        });

        instances.set(wrapper, lenis);
        initScenes(wrapper, lenis);
    });
}

document.addEventListener('DOMContentLoaded', init);
document.addEventListener('livewire:navigated', init);
