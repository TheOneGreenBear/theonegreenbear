// Quick search: Ctrl+K (or /) or the magnifier in the navbar opens a box that finds pages, posts,
// projects, games, anime and kit. The whole list is small, so it is fetched once, the first time the
// box opens, and searched right here on every key press. Markup in components/quick-search.
//
// A few words do something other than search. They're not written down anywhere else.

import { found } from './Discoveries';
import { switchNight } from './NightSwitch';
import { callTheBears, glitch, releaseBear } from './Tricks';

const MAX_PER_GROUP = 6;

const tricks = new Map([
    ['bear', { title: 'Release the bear', detail: 'at your own risk', run: releaseBear, joke: 'gate' }],
    ['sudo', { title: 'Permission denied', detail: 'the bear has been told', run: releaseBear, joke: 'root' }],
    ['root', { title: 'Permission denied', detail: 'the bear has been told', run: releaseBear, joke: 'root' }],
    ['glitch', { title: 'Shake the signal', detail: 'briefly', run: glitch, joke: 'cable' }],
    ['dark', { title: 'Feed the bear', detail: 'it eats light', run: switchNight, joke: 'fed' }],
    ['night', { title: 'Feed the bear', detail: 'it eats light', run: switchNight, joke: 'fed' }],
    ['light', { title: 'Feed the bear', detail: 'or have it cough something up', run: switchNight, joke: 'fed' }],
    ['honey', { title: 'Put out some honey', detail: 'they can smell it', run: callTheBears, joke: 'honey' }],
]);

/** Lowercase and without accents, so "pokemon" finds "Pokémon". */
const plain = (text) => text.toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '');

let groups; // A promise of the whole list, once it has been asked for.
const actions = new WeakMap(); // The tricks: results that run something instead of opening a page.

async function load(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error(`The search list answered ${response.status}`);

    return (await response.json()).map((group) => ({
        ...group,
        items: group.items.map((item) => ({ ...item, name: plain(item.title), text: plain(`${item.title} ${item.detail ?? ''}`) })),
    }));
}

/** How well an item matches: 0 for not at all, 4 when its name starts with what was typed. */
function rank({ name, text }, query, words) {
    if (!words.every((word) => text.includes(word))) return 0;
    if (name.startsWith(query)) return 4;
    if (name.includes(` ${query}`)) return 3;

    return words.every((word) => name.includes(word)) ? 2 : 1;
}

/** What to show for the typed text: the pages when there is none, otherwise the best matches of each group. */
function find(all, typed) {
    const query = plain(typed).trim();
    const words = query.split(/\s+/);

    if (query === '') {
        const files = all.filter((group) => !group.start).flatMap((group) => group.items);
        const random = files[Math.floor(Math.random() * files.length)];
        const surprise = random && { title: 'Open a random file', detail: `1 of ${files.length}`, url: random.url };

        return [...all.filter((group) => group.start), ...(surprise ? [{ name: 'Surprise me', items: [surprise] }] : [])];
    }

    const found = all.map((group) => ({
        name: group.name,
        total: group.items.length,
        items: group.items
            .map((item) => [rank(item, query, words), item])
            .filter(([score]) => score > 0)
            .sort(([a], [b]) => b - a)
            .map(([, item]) => item),
    }));

    if (tricks.has(query)) found.unshift({ name: 'Classified', items: [tricks.get(query)] });

    return found.filter((group) => group.items.length > 0);
}

const optionsIn = (box) => [...box.querySelectorAll('[role=option]')];

/** Mark one result as the chosen one; the keyboard focus itself stays in the text field. */
function select(box, option) {
    optionsIn(box).forEach((other) => other.setAttribute('aria-selected', String(other === option)));
    const input = box.querySelector('input');
    option ? input.setAttribute('aria-activedescendant', option.id) : input.removeAttribute('aria-activedescendant');
}

function draw(box, results, limit) {
    const copy = (name) => box.querySelector(`template[data-search-${name}]`).content.firstElementChild.cloneNode(true);
    let number = 0;

    const lists = results.map((group, index) => {
        const list = copy('group');
        const heading = list.querySelector('[data-search-name]');
        heading.id = `search-group-${index}`;
        heading.textContent = group.name;
        list.setAttribute('aria-labelledby', heading.id);
        if (group.total) list.querySelector('[data-search-count]').textContent = `${group.items.length}/${group.total}`;

        group.items.slice(0, limit).forEach((item) => {
            const option = copy('option');
            option.id = `search-option-${number++}`;
            option.href = item.url ?? '#';
            option.querySelector('[data-search-title]').textContent = item.title;
            option.querySelector('[data-search-detail]').textContent = item.detail ?? '';
            if (item.run) actions.set(option, item);
            list.append(option);
        });

        return list;
    });

    const area = box.querySelector('[role=listbox]');
    area.replaceChildren(...lists);
    area.scrollTop = 0;
    select(box, optionsIn(box)[0]);
}

async function refresh(box) {
    const input = box.querySelector('input');
    const status = box.querySelector('[data-search-status]');

    try {
        const all = await groups;
        const typed = input.value.trim();
        const results = find(all, typed);
        const total = results.reduce((sum, group) => sum + group.items.length, 0);

        draw(box, results, typed ? MAX_PER_GROUP : Infinity);
        status.textContent = typed ? `${total || 'No'} ${total === 1 ? 'result' : 'results'}` : '';
    } catch {
        groups = undefined; // Ask again next time.
        draw(box, [], 0);
        status.textContent = 'The list did not load. Close this and try again.';
    }
}

function open(box) {
    if (box.open) return;

    box.showModal();
    box.querySelector('input').select();
    if (!groups) box.querySelector('[data-search-status]').textContent = 'Loading…';
    groups ??= load(box.dataset.search);
    refresh(box);
}

// The listeners sit on the document, so they also work for a page that Livewire has swapped in.
const theBox = () => document.querySelector('dialog[data-search]');

document.addEventListener('keydown', (event) => {
    const box = theBox();
    if (!box) return;

    const typing = event.target.closest?.('input, textarea, select, [contenteditable]');
    const ctrlK = event.key?.toLowerCase() === 'k' && (event.ctrlKey || event.metaKey) && !event.shiftKey && !event.altKey;
    const slash = event.key === '/' && !typing && !event.ctrlKey && !event.metaKey && !event.altKey;

    if (ctrlK || slash) {
        event.preventDefault();
        ctrlK && box.open ? box.close() : open(box);
        return;
    }

    if (!event.target.closest?.('[data-search] input') || event.isComposing) return;

    const options = optionsIn(box);
    const current = options.findIndex((option) => option.getAttribute('aria-selected') === 'true');

    if (options.length > 0 && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
        event.preventDefault();
        const next = options.at((current + (event.key === 'ArrowDown' ? 1 : -1)) % options.length);
        select(box, next);
        next.scrollIntoView({ block: 'nearest' });
    } else if (event.key === 'Enter') {
        event.preventDefault();
        options[current]?.click();
    }
});

document.addEventListener('input', (event) => {
    if (event.target.matches('[data-search] input')) refresh(theBox());
});

document.addEventListener('pointermove', (event) => {
    const option = event.target.closest?.('[data-search] [role=option]');
    if (option && option.getAttribute('aria-selected') !== 'true') select(theBox(), option);
});

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-search-open]')) return open(theBox());

    const box = event.target.closest('dialog[data-search]');
    if (!box) return;

    const option = event.target.closest('[role=option]');

    // A click on the backdrop lands on the dialog itself.
    if (option || event.target === box || event.target.closest('[data-search-close]')) box.close();

    if (actions.has(option)) {
        event.preventDefault();
        const { run, joke } = actions.get(option);
        run();
        found(joke);
    }
});
