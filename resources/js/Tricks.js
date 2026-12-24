// Small surprises hidden in quick search. Styles are under "Tricks" in app.css.

/** The bear looks over the bottom edge of the screen, then thinks better of it. */
export function releaseBear() {
    if (document.querySelector('.bear-peek')) return;

    const bear = new Image();
    bear.src = '/img/bear-760.webp';
    bear.alt = '';
    bear.className = 'bear-peek';
    bear.addEventListener('animationend', () => bear.remove());
    document.body.append(bear);
}

/** The whole window loses its signal for a moment. */
export function glitch() {
    const frame = document.querySelector('[data-smooth-scroll]');

    frame.classList.add('is-glitching');
    setTimeout(() => frame.classList.remove('is-glitching'), 900);
}
