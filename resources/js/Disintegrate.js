/**
 * Turns an image into green dust on hover (or tap) and pulls it back together afterwards.
 *
 * How it works: the image is drawn once to an off-screen canvas so we can read its pixels.
 * Every few pixels that aren't transparent become a particle that remembers its "home" spot.
 * While animating, a canvas laid over the image draws the intact image, cuts out the cells
 * whose particle has left, and draws the flying particles on top.
 */

const GAP = 3; // CSS px between sampled pixels: smaller = more, finer particles (and more work).
const SPREAD = 0.45; // How much of the run time the release sweep takes across the image.
const PAD = 0.6; // Extra canvas room around the image, as a fraction of its size, for drifting dust.

// Every particle is pushed into this green ramp, from deep shadow to a bright glow.
const GREENS = [
    [10, 46, 8],
    [24, 92, 16],
    [55, 170, 30],
    [79, 224, 42],
    [150, 255, 110],
];

function toGreen(r, g, b) {
    const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
    const [cr, cg, cb] = GREENS[Math.min(GREENS.length - 1, Math.floor(lum * GREENS.length))];
    return `rgb(${cr} ${cg} ${cb})`;
}

export function initDisintegrate(wrapperId) {
    const wrapper = document.getElementById(wrapperId);
    const img = wrapper?.querySelector('img');

    if (!img || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const canvas = document.createElement('canvas');
    canvas.setAttribute('aria-hidden', 'true');
    canvas.style.cssText = `position:absolute;pointer-events:none;inset:-${PAD * 100}%;width:${100 + PAD * 200}%;height:${100 + PAD * 200}%;opacity:0;`;
    wrapper.appendChild(canvas);
    const ctx = canvas.getContext('2d');

    let particles = [];
    let w = 0; // image size in CSS px
    let h = 0;
    let ox = 0; // where the image sits inside the bigger canvas
    let oy = 0;
    let mode = 'idle'; // idle | out | in
    let t = 0; // 0..1 progress of the current run
    let running = false;

    function build() {
        w = img.clientWidth;
        h = img.clientHeight;
        if (!w || !h) return;

        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        ox = w * PAD;
        oy = h * PAD;
        canvas.width = Math.round((w + ox * 2) * dpr);
        canvas.height = Math.round((h + oy * 2) * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        // Read the pixels at display size; one sample per GAP x GAP cell.
        const off = document.createElement('canvas');
        off.width = w;
        off.height = h;
        const octx = off.getContext('2d', { willReadFrequently: true });
        octx.drawImage(img, 0, 0, w, h);
        const data = octx.getImageData(0, 0, w, h).data;

        particles = [];
        for (let y = 0; y < h; y += GAP) {
            for (let x = 0; x < w; x += GAP) {
                const i = (y * w + x) * 4;
                if (data[i + 3] < 128) continue;

                particles.push({
                    hx: x,
                    hy: y,
                    x,
                    y,
                    vx: 0,
                    vy: 0,
                    // Sweep from the left edge across, with some noise so the edge looks ragged.
                    delay: (x / w) * SPREAD + Math.random() * 0.12,
                    color: toGreen(data[i], data[i + 1], data[i + 2]),
                    size: GAP * (0.6 + Math.random() * 0.7),
                    life: 0, // 0 = at home, 1 = fully gone
                });
            }
        }
    }

    function start(next) {
        if (mode === next) return;
        if (!particles.length) build();
        if (!particles.length) return;

        mode = next;
        t = mode === 'out' ? Math.min(t, 1) : t;
        canvas.style.opacity = '1';
        img.style.opacity = '0';

        if (!running) {
            running = true;
            requestAnimationFrame(frame);
        }
    }

    function frame() {
        ctx.clearRect(0, 0, w + ox * 2, h + oy * 2);

        // The intact image, with the cells that have left cut out of it.
        ctx.globalCompositeOperation = 'source-over';
        ctx.drawImage(img, ox, oy, w, h);
        ctx.globalCompositeOperation = 'destination-out';
        for (const p of particles) {
            if (p.life > 0) ctx.fillRect(ox + p.hx, oy + p.hy, GAP, GAP);
        }
        ctx.globalCompositeOperation = 'source-over';

        let allHome = true;

        if (mode === 'out') {
            t = Math.min(1.4, t + 0.012);

            for (const p of particles) {
                if (t < p.delay) continue;

                if (p.life === 0) {
                    // Released: a push up and to the right, plus a little chaos.
                    p.vx = 0.6 + Math.random() * 1.6;
                    p.vy = -0.4 - Math.random() * 1.4;
                }
                p.vx += (Math.random() - 0.5) * 0.25;
                p.vy += (Math.random() - 0.5) * 0.25 - 0.015;
                p.x += p.vx;
                p.y += p.vy;
                p.life = Math.min(1, p.life + 0.012 + Math.random() * 0.008);
            }
        } else {
            t = Math.max(0, t - 0.02);

            for (const p of particles) {
                if (p.life === 0) continue;

                // Ease back home; fade back in as it gets close.
                p.x += (p.hx - p.x) * 0.12;
                p.y += (p.hy - p.y) * 0.12;
                p.life = Math.max(0, p.life - 0.03);

                if (Math.abs(p.hx - p.x) < 0.5 && Math.abs(p.hy - p.y) < 0.5 && p.life < 0.05) {
                    p.x = p.hx;
                    p.y = p.hy;
                    p.life = 0;
                } else {
                    allHome = false;
                }
            }
        }

        // The flying dust, with a soft green glow.
        ctx.shadowColor = 'rgb(79 224 42 / 0.8)';
        ctx.shadowBlur = 6;
        for (const p of particles) {
            if (p.life === 0) continue;
            const alpha = mode === 'out' ? 1 - p.life : 1 - p.life * 0.6;
            if (alpha <= 0) continue;
            ctx.globalAlpha = alpha;
            ctx.fillStyle = p.color;
            const s = p.size * (1 - p.life * 0.5);
            ctx.fillRect(ox + p.x, oy + p.y, s, s);
        }
        ctx.globalAlpha = 1;
        ctx.shadowBlur = 0;

        if (mode === 'in' && allHome) {
            // Back together: hand over to the real image and stop drawing.
            mode = 'idle';
            running = false;
            img.style.opacity = '1';
            canvas.style.opacity = '0';
            return;
        }

        requestAnimationFrame(frame);
    }

    // Mouse: dissolve while over the bear. Touch: tap to toggle.
    wrapper.addEventListener('pointerenter', (e) => e.pointerType === 'mouse' && start('out'));
    wrapper.addEventListener('pointerleave', (e) => e.pointerType === 'mouse' && start('in'));
    wrapper.addEventListener('pointerup', (e) => e.pointerType !== 'mouse' && start(mode === 'out' ? 'in' : 'out'));

    // Re-sample if the bear changes size (window resize, rotation).
    new ResizeObserver(() => {
        if (mode === 'idle') particles = [];
    }).observe(img);

    if (img.complete) build();
    else img.addEventListener('load', build, { once: true });
}
