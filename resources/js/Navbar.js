// The mobile menu button and the "More" menu. The listeners sit on the document, so they also work
// for a page that Livewire has swapped in without a full reload.

const openMenus = () => document.querySelectorAll('details[data-menu][open]');

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-menu-toggle]');

    if (button) {
        const open = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', String(open));
        document.getElementById(button.getAttribute('aria-controls')).hidden = !open;
    }

    openMenus().forEach((menu) => {
        if (!menu.contains(event.target)) menu.open = false;
    });
});

// Tabbing out of the menu closes it too.
document.addEventListener('focusout', (event) => {
    const menu = event.target.closest('details[data-menu]');

    if (menu && event.relatedTarget && !menu.contains(event.relatedTarget)) menu.open = false;
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;

    openMenus().forEach((menu) => {
        menu.open = false;
        menu.querySelector('summary').focus();
    });
});
