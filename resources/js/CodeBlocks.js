// Code samples in posts ([data-article]): colours for the languages the site knows, and a button
// that copies the whole block. Without JavaScript they are plain, readable code.

const blocks = document.querySelectorAll('[data-article] pre > code');

/** Colour the blocks marked with a language the highlighter knows (```php), and leave the rest alone. */
async function highlight() {
    const marked = [...blocks].filter((code) => /\blanguage-/.test(code.className));
    if (marked.length === 0) return;

    const { default: hljs } = await import('./Highlighter');

    marked
        .filter((code) => hljs.getLanguage(code.className.match(/\blanguage-(\S+)/)[1]))
        .forEach((code) => hljs.highlightElement(code));
}

function addCopyButton(code) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'copy-code';
    button.textContent = 'Copy';

    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(code.textContent);
            button.textContent = 'Copied';
        } catch {
            button.textContent = 'Press Ctrl+C';
            window.getSelection().selectAllChildren(code);
        }
        setTimeout(() => (button.textContent = 'Copy'), 2000);
    });

    // The button sits beside the scrolling <pre>, so it stays in the corner when long lines scroll.
    const frame = document.createElement('div');
    frame.className = 'code-frame';
    code.parentElement.replaceWith(frame);
    frame.append(code.parentElement, button);
}

highlight();
// Browsers only allow copying on a secure (HTTPS) page.
if (navigator.clipboard) blocks.forEach(addCopyButton);
