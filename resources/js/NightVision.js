// Puts the night look on the page before anything is drawn, so a visitor who chose it never sees a
// flash of the day. Pages are the same for everyone (they are cached), so only the browser knows the
// choice. Loaded on its own at the top of the page; it must stay free of imports and of top-level
// names, which every other script on the page would see. The switch itself is in NightSwitch.js.

try {
    if (window.localStorage.getItem('night-vision') === 'on') {
        document.documentElement.classList.add('night', 'dark');
        document.querySelector('meta[name=theme-color]')?.setAttribute('content', '#0a0f0b');
    }
} catch {
    // The browser keeps nothing for this site: it stays day.
}

// Flux would otherwise go by the device's own light or dark setting, and undo the visitor's choice.
window.Flux ??= { applyAppearance() {} };
