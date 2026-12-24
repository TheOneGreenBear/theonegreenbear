// The year calendar on the debrief page: moving the slider, or pointing at a square, picks a day and
// spells out what's on file for it. The words come from the table under the calendar, which is also
// what visitors without JavaScript read. Markup in components/year-calendar.

const label = new Intl.DateTimeFormat('en-GB', { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' });

function initYearCalendar(root) {
    const squares = [...root.querySelectorAll('[data-days] > span')];
    const slider = root.querySelector('input[type=range]');
    const [date, entries] = ['date', 'entries'].map((name) => root.querySelector(`[data-readout] [data-${name}]`));
    const onFile = new Map([...root.querySelectorAll('tr[data-date]')].map((row) => [row.dataset.date, row.cells[1].textContent]));
    const today = new Date();

    /** Day 1 is 1 January. */
    const show = (number) => {
        const day = new Date(Date.UTC(root.dataset.year, 0, number));
        const text = onFile.get(day.toISOString().slice(0, 10)) ?? (day > today ? 'Classified: it has not happened yet.' : 'Nothing on file.');

        root.querySelector('.is-chosen')?.classList.remove('is-chosen');
        squares[number - 1].classList.add('is-chosen');
        date.textContent = label.format(day);
        entries.textContent = text;
        slider.value = number;
        slider.setAttribute('aria-valuetext', `${date.textContent}: ${text}`);
    };

    const point = (event) => {
        const number = squares.indexOf(event.target) + 1;
        if (number > 0) show(number);
    };

    slider.addEventListener('input', () => show(Number(slider.value)));
    root.addEventListener('pointermove', point);
    root.addEventListener('click', point);

    root.querySelector('[data-scrubber]').hidden = false;
    show(Number(slider.value));
}

document.querySelectorAll('[data-year-calendar]').forEach(initYearCalendar);
