// Small surprises hidden in quick search. Styles are under "Tricks" in app.css.

/** A bear looks over the bottom edge of the screen, then thinks better of it. */
function peek(place = '50%', delay = 0) {
    const bear = new Image();
    bear.src = '/img/bear-760.webp';
    bear.alt = '';
    bear.className = 'bear-peek';
    bear.style.left = place;
    bear.style.animationDelay = `${delay}ms`;
    bear.addEventListener('animationend', () => bear.remove());
    document.body.append(bear);
}

const bearsAreOut = () => document.querySelector('.bear-peek') !== null;

export function releaseBear() {
    if (!bearsAreOut()) peek();
}

/** Honey brings all of them. */
export function callTheBears() {
    if (bearsAreOut()) return;

    peek('50%');
    peek('16%', 250);
    peek('84%', 450);
}

/** The whole window loses its signal for a moment. */
export function glitch() {
    const frame = document.querySelector('[data-smooth-scroll]');

    frame.classList.add('is-glitching');
    setTimeout(() => frame.classList.remove('is-glitching'), 900);
}
