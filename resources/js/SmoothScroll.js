// Smooth scrolling with Lenis (https://lenis.dev) for the framed scroll windows ([data-smooth-scroll]).
//
// The home page's sections ([data-scene]) also stack like scenes in a film edit: each one sticks
// when it reaches the top of the window and the next slides up over it, while the covered scene
// shrinks back, blurs and drains to grey, then fades into the dark. Headings marked [data-reveal]
// rise in as their scene arrives. On mouse and trackpad, one wheel step plays the cut from the hero
// to the next scene, and elsewhere the scroll eases onto a scene boundary when it stops close to
// one. Styles are under "Scenes" in app.css.
//
// Lenis leaves touch scrolling native, and with reduced motion it stops smoothing and the scenes
// stay a plain page.

import Lenis from 'lenis';
import Snap from 'lenis/snap';
import 'lenis/dist/lenis.css';

// Feel. LERP is how much of the remaining distance each frame covers: higher stops sooner (0.15
// settles in about half a second; 1 would be no smoothing). The snap eases onto a scene edge when
// the scroll stops within SNAP_DISTANCE of one, after SNAP_DELAY ms, taking SNAP_DURATION seconds.
const LERP = 0.15;
const SNAP_DISTANCE = '15%';
const SNAP_DELAY = 150;
const SNAP_DURATION = 0.5;
// The cut from the hero to the next scene: HERO_CUT_DURATION seconds, then wheel input is ignored
// until it has been quiet for HERO_CUT_QUIET ms, so the tail of a trackpad swipe can't carry on.
const HERO_CUT_DURATION = 0.7;
const HERO_CUT_QUIET = 150;
const easeOutCubic = (t) => 1 - (1 - t) ** 3;
const easeInOutCubic = (t) => (t < 0.5 ? 4 * t ** 3 : 1 - (-2 * t + 2) ** 3 / 2);

const instances = new Map();

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const clamp = (n) => Math.min(1, Math.max(0, n));

/** The Lenis instance driving a scroll window, if it has one (so others can scroll it smoothly too). */
export const lenisFor = (wrapper) => instances.get(wrapper);

/**
 * The hero is a title card: one wheel step down from it plays the cut to the next scene in one go,
 * and one step up from the top of that scene plays it back, instead of a whole window of scrolling.
 */
function initHeroCut(lenis, hero) {
    let busy = false;
    let quietUntil = 0;

    const done = () => {
        busy = false;
        quietUntil = performance.now() + HERO_CUT_QUIET;
    };

    // Runs before Lenis handles each wheel or touch event; returning false keeps Lenis out of it.
    lenis.options.virtualScroll = ({ deltaY, event }) => {
        if (event.type !== 'wheel' || event.ctrlKey || event.target.closest?.('[data-lenis-prevent]')) return true;

        const now = performance.now();

        if (busy || now < quietUntil) {
            quietUntil = now + HERO_CUT_QUIET;
            if (event.cancelable) event.preventDefault();
            return false;
        }

        const end = hero.offsetHeight;
        const at = lenis.targetScroll;
        let target = null;

        if (deltaY > 0 && at < end - 1) target = end;
        else if (deltaY < 0 && at > 0 && at <= end + 1) target = 0;

        if (target === null) return true;

        if (event.cancelable) event.preventDefault();
        busy = true;
        lenis.scrollTo(target, { duration: HERO_CUT_DURATION, easing: easeInOutCubic, lock: true, force: true, onComplete: done });
        // In case something else takes over the scroll before it finishes.
        setTimeout(() => busy && done(), HERO_CUT_DURATION * 1000 + 200);

        return false;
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

    // Snap points: where each scene starts and, for scenes taller than the window, where it ends.
    const snap = matchMedia('(pointer: fine)').matches
        ? new Snap(lenis, {
            type: 'proximity',
            distanceThreshold: SNAP_DISTANCE,
            debounce: SNAP_DELAY,
            duration: SNAP_DURATION,
            easing: easeOutCubic,
        })
        : null;
    let removeSnaps = [];

    const layout = () => {
        const height = wrapper.clientHeight;
        // The scenes run back to back from the top of the window's content. (Their offsetTop can't be
        // used: a stuck scene reports where it's stuck, not where it sits in the page.)
        let start = 0;

        removeSnaps.forEach((remove) => remove());
        removeSnaps = [];

        scenes.forEach((scene) => {
            const sceneHeight = scene.offsetHeight;

            // A scene taller than the window sticks only once its bottom edge is in view, so all
            // of it can be read before the next one slides over.
            scene.style.setProperty('--scene-top', `${Math.min(0, height - sceneHeight)}px`);

            if (snap) {
                removeSnaps.push(snap.add(start));
                if (sceneHeight > height + 1) removeSnaps.push(snap.add(start + sceneHeight - height));
            }

            start += sceneHeight;
        });

        update();
    };

    const resizeObserver = new ResizeObserver(layout);
    resizeObserver.observe(wrapper);
    scenes.forEach((scene) => resizeObserver.observe(scene));

    wrapper.addEventListener('scroll', update, { passive: true });
    layout();

    if (scenes.length > 1) initHeroCut(lenis, scenes[0]);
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
