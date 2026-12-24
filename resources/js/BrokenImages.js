// Cover art comes from other sites, so now and then one is missing. Images marked data-hide-broken
// disappear when that happens and leave their plain background, instead of a broken-image icon.

const hide = (image) => {
    image.style.visibility = 'hidden';
};

// Loading errors don't bubble, but they can be caught on the way down (the last argument).
document.addEventListener('error', ({ target }) => target instanceof HTMLImageElement && 'hideBroken' in target.dataset && hide(target), true);

// Images that had already failed before this script ran.
document.querySelectorAll('img[data-hide-broken]').forEach((image) => {
    if (image.complete && image.naturalWidth === 0) hide(image);
});
