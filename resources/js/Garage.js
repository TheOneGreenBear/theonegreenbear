// The garage page: the fault finder, parts list and logbook beside the 3D car (markup in garage.blade.php).
//
// Everything is already on the page as plain sections with real links between them, so it reads fine
// without JavaScript. With it, one section shows at a time, the search ranks faults and explains fault
// codes, and opening something points it out on the car. The 3D code is big, so it loads separately
// (garage/viewer.js), and the rest works while it loads or if the browser can't run it.

import { found } from './Discoveries';
import { lenisFor } from './SmoothScroll';

const CODE = /\b[PCBU][0-9A-F]{4}\b/gi;
const IGNORED_WORDS = new Set('a an and at but car does for from has have i in is it its my no not of on or the then there to very when while with wont'.split(' '));

const wordsIn = (text) => text.toLowerCase().replace(/['’]/g, '').match(/[a-z0-9]+/g) ?? [];
/** Drops common endings, so "shakes", "shaking" and "shake" all match. */
const stem = (word) => (word.length > 4 ? word.replace(/(ing|ed|es|s|e|y)$/, '') : word);
/** Also matches while you're still typing: "vibr" finds "vibration". */
const sameWord = (typed, word) => word.startsWith(typed) || stem(word) === stem(typed);

function initGarage(root) {
    const $ = (selector, from = root) => from.querySelector(selector);
    const $$ = (selector, from = root) => [...from.querySelectorAll(selector)];

    root.classList.add('is-live');

    const stage = $('[data-stage]');
    const panel = $('[data-panel]');
    const views = $$('[data-view]');
    const status = $('[data-stage-status]');
    const label = $('[data-stage-label]');
    const codes = JSON.parse($('[data-codes]').textContent);
    const names = Object.fromEntries($$('[data-part-link]').map((link) => [link.dataset.partLink, link.dataset.name]));
    const systems = Object.fromEntries($$('[data-part-link]').map((link) => [link.dataset.partLink, link.dataset.system]));
    let viewer = null;

    // ------------------------------------------------------------------------------ Sections
    const checksOf = (view) => $$('[data-check]', view);
    const partsOf = (view) => {
        if (view.dataset.part) return [view.dataset.part];
        // The logbook and its entries. A part can leave the car manual after it was logged.
        if (view.dataset.parts !== undefined) return view.dataset.parts.split(' ').filter((id) => names[id]);
        return checksOf(view).map((check) => check.dataset.check);
    };

    /** Point the 3D view at whatever the open section is about. */
    const showOnCar = (view) => {
        if (!viewer) return;
        const current = $('[data-check].is-current', view);
        viewer.focus([...new Set(partsOf(view))], view.dataset.part ?? current?.dataset.check ?? null);
    };

    const open = (id, { scroll = true } = {}) => {
        const view = views.find((v) => v.id === id) ?? views[0];
        views.forEach((v) => v.classList.toggle('is-open', v === view));
        showOnCar(view);

        if (!scroll) return;
        view.querySelector('[data-view-title]')?.focus({ preventScroll: true });

        // Bring the top of the panel into view, below the navbar and (on small screens) the 3D view.
        const scroller = root.closest('[data-smooth-scroll]');
        const stacked = getComputedStyle(stage).position === 'sticky';
        const covered = (scroller.querySelector('.site-nav')?.offsetHeight ?? 0) + (stacked ? stage.offsetHeight : 0);
        const top = panel.getBoundingClientRect().top - scroller.getBoundingClientRect().top - covered - 16;
        if (top >= 0 && !stacked) return;
        const target = scroller.scrollTop + top;
        const lenis = lenisFor(scroller);
        lenis ? lenis.scrollTo(target, { force: true }) : scroller.scrollTo({ top: target });
    };

    const go = (id) => {
        const url = new URL(window.location.href);
        url.hash = id === views[0].id ? '' : id;
        if (url.hash !== window.location.hash) window.history.pushState(null, '', url);
        open(id);
    };

    root.addEventListener('click', (event) => {
        const link = event.target.closest('a[href^="#"]');
        if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        event.stopPropagation(); // Otherwise Lenis scrolls to the link's target as well.
        go(link.hash.slice(1));
    });
    window.addEventListener('popstate', () => open(window.location.hash.slice(1), { scroll: false }));

    // ------------------------------------------------------------------------------ Working through a fault
    const setCurrent = (view, check) => {
        checksOf(view).forEach((c) => c.classList.toggle('is-current', c === check));
        showOnCar(view);
    };

    const updateProgress = (view) => {
        const checks = checksOf(view);
        const fine = checks.filter((c) => c.classList.contains('is-fine')).length;
        const found = checks.some((c) => c.classList.contains('is-found'));
        checks.forEach((check) => $$('[data-mark]', check).forEach((button) =>
            button.setAttribute('aria-pressed', check.classList.contains(`is-${button.dataset.mark}`))));
        $('[data-progress]', view).textContent = found
            ? 'Cause found. Fix it, clear the codes and road test.'
            : fine === checks.length
                ? 'Everything here is ruled out. Read the codes again, or ask a Jaguar specialist.'
                : fine
                    ? `${fine} of ${checks.length} ruled out.`
                    : '';
        $('[data-restart]', view).hidden = !fine && !found;
    };

    views.filter((view) => view.dataset.fault !== undefined).forEach((view) => {
        view.addEventListener('click', (event) => {
            const check = event.target.closest('[data-check]');

            if (event.target.closest('[data-restart]')) {
                checksOf(view).forEach((c) => c.classList.remove('is-fine', 'is-found'));
                setCurrent(view, checksOf(view)[0]);
                updateProgress(view);
            } else if (event.target.closest('[data-show]')) {
                setCurrent(view, check);
            } else if (event.target.closest('[data-mark]')) {
                const result = `is-${event.target.closest('[data-mark]').dataset.mark}`;
                const undo = check.classList.contains(result);
                check.classList.remove('is-fine', 'is-found');
                if (!undo) check.classList.add(result);

                const next = checksOf(view).find((c) => !c.classList.contains('is-fine') && !c.classList.contains('is-found'));
                setCurrent(view, result === 'is-fine' && !undo && next ? next : check);
                updateProgress(view);
            }
        });
        checksOf(view)[0].classList.add('is-current');
    });

    // ------------------------------------------------------------------------------ Search
    const search = $('[data-search]');
    const faultList = $('[data-fault-list]');
    const faults = $$('[data-fault-link]').map((link, order) => {
        const view = document.getElementById(link.hash.slice(1));
        return { item: link.closest('li'), order, strong: wordsIn(`${link.textContent} ${link.dataset.keywords}`), weak: wordsIn(view.textContent) };
    });
    const partLinks = $$('[data-part-link]').map((link) => ({ link, item: link.closest('li'), words: wordsIn(`${link.dataset.name} ${link.dataset.numbers}`) }));
    const codeResults = $('[data-code-results]');
    const codeTemplate = $('[data-code-template]');

    const explainCode = (code) => {
        const known = codes[code];
        const card = codeTemplate.content.cloneNode(true);
        $('[data-code]', card).textContent = code;
        const jaguarOnly = ['1', '3'].includes(code[1]) || code[0] === 'B';
        $('[data-meaning]', card).textContent = known?.meaning ?? (jaguarOnly
            ? 'This looks like a Jaguar-specific code, so it needs a reader that supports Jaguar. Type the symptom instead to find where to start.'
            : 'This code isn’t in the list yet. Type the symptom instead to find where to start.');
        const link = $('a', card);
        if (known) link.href = `#fault-${known.fault}`;
        else link.remove();
        return card;
    };

    const runSearch = () => {
        const text = search.value.trim();
        const found = [...new Set((text.match(CODE) ?? []).map((code) => code.toUpperCase()))];
        const typed = wordsIn(text.replace(CODE, '')).filter((word) => word.length > 1 && !IGNORED_WORDS.has(word));

        codeResults.replaceChildren(...found.map(explainCode));

        const linked = new Set(found.map((code) => codes[code]?.fault).filter(Boolean));
        const scored = faults.map((fault) => ({
            ...fault,
            score: (linked.has(fault.item.dataset.fault) ? 100 : 0) + typed.reduce((sum, word) =>
                sum + (fault.strong.some((w) => sameWord(word, w)) ? 4 : fault.weak.some((w) => sameWord(word, w)) ? 1 : 0), 0),
        }));
        const best = Math.max(...scored.map((fault) => fault.score));
        const searching = found.length > 0 || typed.length > 0;
        const keep = (fault) => !searching || (fault.score > 0 && fault.score >= best * 0.45);

        scored.sort((a, b) => (searching ? b.score - a.score : 0) || a.order - b.order).forEach((fault) => {
            fault.item.hidden = !keep(fault);
            faultList.append(fault.item);
        });

        partLinks.forEach(({ item, words }) => {
            item.hidden = searching && !typed.some((word) => words.some((w) => sameWord(word, w)));
        });
        $$('[data-part-group]').forEach((group) => {
            const any = $$('li', group).some((item) => !item.hidden);
            group.hidden = !any;
            group.open = searching && any;
        });

        const anyFault = scored.some(keep);
        const anyPart = partLinks.some(({ item }) => !item.hidden);
        $('[data-fault-section]').hidden = !anyFault;
        $('[data-part-section]').hidden = !anyPart;
        $('[data-no-results]').hidden = anyFault || anyPart || found.length > 0;
    };

    search.addEventListener('input', runSearch);
    $('[data-search-form]').addEventListener('submit', (event) => event.preventDefault());

    // ------------------------------------------------------------------------------ 3D controls
    const reapply = () => {
        const body = $('[data-body]:checked').value;
        viewer.setBody(body);
        $$('[data-system-toggle]').forEach((box) => viewer.setSystem(box.value, box.checked));
        viewer.setExplode(Number($('[data-explode]').value) / 100);
    };

    const wireControls = () => {
        $$('[data-body]').forEach((input) => input.addEventListener('change', () => viewer.setBody(input.value)));
        $$('[data-system-toggle]').forEach((box) => box.addEventListener('change', () => viewer.setSystem(box.value, box.checked)));
        $('[data-explode]').addEventListener('input', (event) => viewer.setExplode(Number(event.target.value) / 100));
        $('[data-explode]').addEventListener('change', (event) => event.target.value === event.target.max && found('bolts'));
        $$('[data-camera]').forEach((button) => button.addEventListener('click', () => viewer.setView(button.dataset.camera)));
        $$('[data-zoom]').forEach((button) => button.addEventListener('click', () => viewer.zoom(Number(button.dataset.zoom))));
        $('[data-only-none]').addEventListener('click', () => {
            const boxes = $$('[data-system-toggle]');
            const on = !boxes.every((box) => box.checked);
            boxes.forEach((box) => { box.checked = on; });
            reapply();
        });
        reapply();
    };

    open(window.location.hash.slice(1), { scroll: false });
    runSearch();

    import('./garage/viewer')
        .then(({ createViewer }) => {
            viewer = createViewer(stage, {
                systems,
                onPick: (id) => go(`part-${id}`),
                onHover: (id, x, y) => {
                    label.hidden = !id;
                    if (!id) return;
                    label.textContent = names[id];
                    label.style.transform = `translate(${Math.min(x + 14, stage.clientWidth - label.offsetWidth - 8)}px, ${Math.max(8, y - 30)}px)`;
                },
            });
            wireControls();
            $('[data-controls]').disabled = false;
            status.hidden = true;
            const view = views.find((v) => v.classList.contains('is-open'));
            if (view !== views[0]) showOnCar(view);
        })
        .catch((error) => {
            console.error(error);
            status.textContent = 'The 3D view can’t run in this browser. The fault finder and parts list still work.';
        });
}

document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('[data-garage]').forEach(initGarage));
