// The outside trim and the edges of the engine bay: covers, seals, hinges, badges, plates and brackets.
// These sit on the skin from body.js, so they follow it if the outline changes.

import { AXLE, skin, WHEEL_RADIUS } from './body';
import { bolts, box, cyl, pipe, piece, ring, sheet, turned } from './shapes';

const SIDES = [1, -1];
const both = (build) => () => SIDES.map(build);
const one = (explode, ...shapes) => [piece(explode, ...shapes)];
const mix = (a, b, t) => a + (b - a) * t;
const ease = (t) => { const c = Math.max(0, Math.min(1, t)); return c * c * (3 - 2 * c); };

/** The value at `t` on a line through [t, ...values] points. */
const through = (points, t) => {
    const i = Math.max(1, points.findIndex(([at]) => at >= t));
    const [a, b] = [points[i - 1], points[i]];
    return a.slice(1).map((v, j) => mix(v, b[j + 1], (t - a[0]) / (b[0] - a[0])));
};

/** The height of the bonnet's surface over a spot in the engine bay. */
const bonnetAt = (x, z) => {
    let along = x;
    let point;
    for (let i = 0; i < 12; i++) {
        point = skin.top(along, Math.max(0, 1 - Math.abs(z) / skin.top(along, 0)[2]));
        along += x - point[0];
    }
    return point[1];
};

/** The bottom edge of the windscreen at a distance z off centre. */
const screenEdge = (z) => {
    let x = 1;
    let f = 1;
    for (let i = 0; i < 8; i++) {
        f = Math.max(0.645, 1 - (0.4 * Math.abs(z)) / skin.house(x, 0.6)[2]);
        x = 0.52 + 0.62 * f;
    }
    return [x, skin.house(x, f)[1] - 0.006];
};

const front = (z, y, out = 0) => [skin.noseX(z, 1, y) + out, y, z];
const rear = (z, y, out = 0) => [skin.noseX(z, -1, y) - out, y, z];

/** Thin crossing strips over a surface. `at(u, v)` is the surface. */
const mesh = (look, at, across, up, size = 0.0016) => {
    const strip = (count, build) => Array.from({ length: count }, (_, i) => ({ ...sheet(look, build((i + 0.5) / count), 6, 1), smooth: true }));
    const [a, b, c] = [at(0, 0.5), at(1, 0.5), at(0.5, 0)];
    const wide = size / Math.hypot(...a.map((v, i) => v - b[i]));
    const tall = size / (2 * Math.hypot(...c.map((v, i) => v - at(0.5, 1)[i])));
    return [strip(across, (m) => (u, v) => at(m + (v - 0.5) * 2 * wide, u)), strip(up, (m) => (u, v) => at(u, m + (v - 0.5) * 4 * tall))];
};

/** A flat bar between two [x, y] points, at z. */
const bar = (look, from, to, thick, wide, z) => {
    const [dx, dy] = [to[0] - from[0], to[1] - from[1]];
    const shape = box(look, [Math.hypot(dx, dy), thick, wide], [0, 0, 0]);
    shape.geometry.rotateZ(Math.atan2(dy, dx)).translate((from[0] + to[0]) / 2, (from[1] + to[1]) / 2, z);
    return shape;
};

/** Raised lettering on the back of the car. Letters are strokes through [along, up] points from 0 to 1. */
const LETTERS = {
    J: [[0, 0.2], [0.3, 0], [0.7, 0.1], [0.75, 1]], A: [[0, 0], [0.5, 1], [1, 0], null, [0.22, 0.35], [0.78, 0.35]],
    G: [[0.95, 0.85], [0.5, 1], [0.05, 0.5], [0.5, 0], [0.95, 0.12], [0.95, 0.5], [0.6, 0.5]], U: [[0.08, 1], [0.1, 0.2], [0.5, 0], [0.9, 0.2], [0.92, 1]],
    R: [[0.1, 0], [0.1, 1], [0.8, 0.95], [0.8, 0.55], [0.1, 0.5], null, [0.45, 0.5], [0.95, 0]], X: [[0, 0], [1, 1], null, [0, 1], [1, 0]], F: [[0.1, 0], [0.1, 1], [0.95, 1], null, [0.1, 0.52], [0.8, 0.52]],
};
const lettering = (look, text, [z, y], [width, height, gap], weight, out) => [...text].flatMap((letter, i) => LETTERS[letter].slice(1).flatMap((to, j) => {
    const from = LETTERS[letter][j];
    if (!from || !to) return [];
    const [z0, y0, z1, y1] = [from, to].flatMap(([a, b]) => [z + i * (width + gap) + a * width, y + b * height]);
    const stroke = box(look, [0.004, weight, Math.hypot(z1 - z0, y1 - y0) + weight * 0.7], [0, 0, 0]);
    stroke.geometry.rotateX(-Math.atan2(y1 - y0, z1 - z0)).translate(...rear((z0 + z1) / 2, (y0 + y1) / 2, out));
    return [stroke];
}));

/** A leaping cat on the boot lid, 15 cm long: a body, four legs and a tail, each [along, height, half thickness]. */
const CAT = [
    [[0, 0.8, 0.02], [0.03, 0.82, 0.08], [0.09, 0.88, 0.1], [0.14, 0.87, 0.12], [0.2, 0.78, 0.12], [0.3, 0.72, 0.19], [0.4, 0.68, 0.17], [0.52, 0.62, 0.12], [0.62, 0.57, 0.14], [0.7, 0.5, 0.16], [0.76, 0.42, 0.08]],
    [[0.02, 0.36, 0.03], [0.08, 0.42, 0.04], [0.18, 0.52, 0.06], [0.3, 0.64, 0.12]],
    [[0.07, 0.24, 0.03], [0.13, 0.31, 0.04], [0.22, 0.46, 0.06], [0.33, 0.62, 0.1]],
    [[0.62, 0.5, 0.12], [0.72, 0.36, 0.12], [0.78, 0.2, 0.06], [0.88, 0.13, 0.04], [0.95, 0.03, 0.03]],
    [[0.66, 0.5, 0.12], [0.77, 0.4, 0.1], [0.84, 0.29, 0.05], [0.94, 0.22, 0.04], [1, 0.12, 0.03]],
    [[0.7, 0.58, 0.05], [0.8, 0.56, 0.035], [0.9, 0.49, 0.03], [1, 0.5, 0.03], [1.07, 0.6, 0.02]],
];
const leaper = (z, y) => CAT.map((limb) => sheet('alloy', (u, v) => {
    const along = mix(limb[0][0], limb.at(-1)[0], u);
    const [height, half] = through(limb, along);
    return rear(z + along * 0.15, y + (height + (v - 0.5) * 2 * half) * 0.052, 0.002 + 0.005 * Math.sin(Math.PI * v));
}, (limb.length - 1) * 3, 4));

/** Where the rubber seal runs: behind the engine, then forward round the damper tops. */
const SEAL = [[1.275, 0], [1.28, 0.2], [1.3, 0.34], [1.4, 0.44], [1.53, 0.488], [1.605, 0.57], [1.64, 0.66], [1.655, 0.745]];

const SCUTTLE = { half: 0.735, front: 1.262 };
const scuttleAt = (u, v) => {
    const z = (u * 2 - 1) * SCUTTLE.half;
    const [x0, y0] = screenEdge(z);
    const x = mix(x0, SCUTTLE.front, Math.min(1, v / 0.92));
    const flat = bonnetAt(x, z) - 0.03;
    const top = Math.min(y0, bonnetAt(x0, z) + (y0 > bonnetAt(x0, z) + 0.01 ? 1 : -0.008));
    return [x, v > 0.95 ? flat - 0.03 : mix(top, flat, ease(v / 0.3)), z];
};

/** One raised intake on the scuttle, centred on z: a box shape that narrows towards the windscreen. */
const intake = (z, half) => {
    const at = (u, v, lift) => {
        const x = mix(1.075, 1.225, v);
        const side = z + (u * 2 - 1) * half * mix(0.72, 1, v);
        return [x, bonnetAt(x, side) - 0.031 + lift, side];
    };
    const rise = (u, v) => 0.022 * ease(Math.min(u, 1 - u) * 8) * ease(v * 6) * ease((1 - v) * 3.2);
    const grid = (u, v) => [mix(0.16, 0.84, u), mix(0.2, 0.8, v)];
    return [
        sheet('trim', (u, v) => at(u, v, rise(u, v)), 14, 10),
        sheet('rubber', (u, v) => { const [a, b] = grid(u, v); return at(a, b, rise(a, b) + 0.0012); }, 6, 5),
        mesh('dark', (u, v) => { const [a, b] = grid(u, v); return at(a, b, rise(a, b) + 0.0024); }, Math.round(half * 90), 7),
    ];
};

/** The cover over the front crossmember: rear and front edges by distance off centre. */
const SLAM = [[0, 2.062, 2.198], [0.25, 2.062, 2.188], [0.37, 2.068, 2.168], [0.42, 2.084, 2.165], [0.5, 2.084, 2.166], [0.54, 2.094, 2.155], [0.557, 2.108, 2.14], [0.562, 2.12, 2.128]];
const slamHeight = (x, z) => mix(Math.min(0.771, bonnetAt(x, z) - 0.009), 0.731, ease((Math.abs(z) - 0.385) / 0.045));

const plate = (look, [x, y], lean, deep) => {
    const parts = [box('trim', [deep, 0.122, 0.534], [-deep / 2, 0, 0]), box(look, [0.003, 0.111, 0.52], [0.002, 0, 0]), ...[0.2, -0.2].map((z) => cyl('steel', 0.006, 0.003, 'x', [0.005, 0, z], 0.006, 10))];
    parts.forEach(({ geometry }) => geometry.rotateY(lean === null ? 0 : Math.PI).rotateZ(lean ?? 0).translate(x, y, 0));
    return parts;
};

const DOORS = [[skin.DOOR.front + 0.004, [0.43, 0.8]], [skin.DOOR.split, [0.43, 0.82]]];

/** A strip just inside the side of the car. */
const inside = (look, [back, ahead], [low, high], s, depth = 0.012) => sheet(look, (u, v) => {
    const [x, y, z] = skin.side(mix(back, ahead, u), mix(low, high, v), -depth);
    return [x, y, z * s];
}, 8, 3);
const teeth = (points, s, size = [0.012, 0.012, 0.014]) => points.map(([x, y]) => {
    const [px, py, z] = skin.side(x, y, -0.018);
    return box('steel', size, [px, py, z * s]);
});

export const trimParts = {
    // ---------------------------------------------------------------------------------- Edges of the engine bay
    'scuttle-panel': () => one([0.05, 0.62, 0], sheet('trim', scuttleAt, 44, 12),
        intake(0.31, 0.12), intake(0, 0.105), intake(-0.31, 0.12), box('trim', [0.14, 0.006, 0.014], [1.15, 0.984, 0]),
        [0.62, 0.46, 0.165, -0.165, -0.46, -0.62].map((z) => cyl('rubber', 0.009, 0.004, 'y', [1.235, bonnetAt(1.235, z) - 0.027, z], 0.007, 10))),
    'bonnet-seal': () => {
        const path = [...[...SEAL].reverse().map(([x, z]) => [x, -z]), ...SEAL.slice(1)].map(([x, z]) => [x, bonnetAt(x, z) - 0.027, z]);
        const last = path.length - 1;
        return one([0.1, 0.72, 0], pipe('rubber', 0.011, path, 7), sheet('dark', (u, v) => {
            const i = Math.min(last - 1, Math.floor(u * last));
            const [x, y, z] = path[i].map((n, j) => mix(n, path[i + 1][j], u * last - i));
            return [x, y - 0.008 - v * 0.024, z];
        }, last * 2, 1));
    },
    'slam-panel': () => one([0.35, 0.45, 0], sheet('trim', (u, v) => {
        // Rows run from a lip at the back, over the top, to a lip at the front.
        const z = Math.sin((u - 0.5) * Math.PI) * 0.562;
        const [back, ahead] = through(SLAM, Math.min(0.5619, Math.abs(z)));
        const x = mix(back, ahead, Math.max(0, Math.min(1, (v * 8 - 1) / 6)));
        return [x, slamHeight(x, z) - (v === 0 ? 0.014 : v === 1 ? 0.028 : 0), z];
    }, 44, 8),
        [-0.24, -0.12, 0.12, 0.24].map((z) => box('trim', [0.085, 0.004, 0.008], [2.115, 0.7725, z])),
        [0.33, 0.06, -0.06, -0.33].map((z) => cyl('rubber', 0.009, 0.004, 'y', [2.15, slamHeight(2.15, z) + 0.002, z], 0.007, 10)),
        SIDES.map((s) => [
            { ...turned('trim', [[0.038, 0], [0.036, 0.007], [0.032, 0.007], [0.03, 0]], 'y', [2.125, 0.731, 0.5 * s], 20) },
            turned('rubber', [[0.024, 0], [0.024, 0.018], [0.02, 0.026], [0.012, 0.026], [0.011, 0.016], [0, 0.016]], 'y', [2.125, 0.731, 0.5 * s], 16),
            Array.from({ length: 8 }, (_, i) => cyl('dark', 0.003, 0.02, 'y', [2.125 + Math.cos(i * 0.785) * 0.0235, 0.742, 0.5 * s + Math.sin(i * 0.785) * 0.0235], 0.003, 5)),
        ])),
    'bonnet-liner': () => one([0.1, 0.78, 0], sheet('rubber', (u, v) => {
        const x = mix(1.32, 1.97, u);
        const z = (v * 2 - 1) * mix(0.64, 0.5, u ** 2);
        const pad = Math.sqrt(Math.abs(Math.sin(u * Math.PI * 4) * Math.sin(v * Math.PI * 6)));
        return [x, bonnetAt(x, z) - 0.009 - 0.006 * pad, z];
    }, 32, 36), [1.34, 1.645, 1.95].flatMap((x) => [0.48, 0, -0.48].map((z) => cyl('dark', 0.013, 0.005, 'y', [x, bonnetAt(x, z) - 0.013, z], 0.013, 12)))),
    'bonnet-hinges': both((s) => piece([-0.1, 0.52, 0.25 * s],
        box('steel', [0.12, 0.045, 0.005], [1.035, 0.858, 0.782 * s]), box('steel', [0.12, 0.005, 0.03], [1.035, 0.836, 0.77 * s]),
        bar('dark', [0.995, 0.872], [1.055, 0.922], 0.018, 0.008, 0.772 * s), bar('dark', [1.05, 0.868], [1.115, 0.918], 0.014, 0.008, 0.772 * s), bar('dark', [1.04, 0.926], [1.27, 0.912], 0.005, 0.026, 0.768 * s),
        [[0.995, 0.872], [1.05, 0.868], [1.055, 0.92], [1.115, 0.916]].map(([x, y]) => cyl('steel', 0.007, 0.022, 'z', [x, y, 0.776 * s], 0.007, 10)),
        bolts([[1.17, 0.915, 0.768 * s], [1.245, 0.91, 0.768 * s], [1.0, 0.841, 0.766 * s], [1.07, 0.841, 0.766 * s]], 'y', 0.008))),
    'bonnet-lifters': both((s) => piece([0.15, 0.4, 0.42 * s],
        cyl('steel', 0.013, 0.085, 'y', [1.17, 0.842, 0.792 * s], 0.013, 14), cyl('dark', 0.015, 0.02, 'y', [1.17, 0.793, 0.792 * s], 0.015, 14), cyl('steel', 0.007, 0.022, 'y', [1.17, 0.895, 0.792 * s], 0.007, 10), cyl('dark', 0.011, 0.005, 'y', [1.17, 0.908, 0.792 * s], 0.011, 12),
        box('steel', [0.05, 0.03, 0.004], [1.17, 0.83, 0.808 * s]), box('power', [0.022, 0.016, 0.018], [1.17, 0.776, 0.792 * s]), pipe('trim', 0.003, [[1.17, 0.77, 0.792 * s], [1.14, 0.745, 0.78 * s], [1.08, 0.74, 0.76 * s]], 5))),
    'strut-caps': both((s) => piece([0, 0.78, 0.15 * s],
        turned('trim', [[0.074, 0], [0.074, 0.006], [0.068, 0.008], [0.066, 0.026], [0.058, 0.034], [0.05, 0.036], [0.047, 0.032], [0, 0.032]], 'y', [AXLE.front, 0.862, 0.58 * s], 32),
        [0, 1, 2].map((i) => { const a = i * 2.094 + 0.5; return box('trim', [0.016, 0.014, 0.016], [1.5 + Math.cos(a) * 0.07, 0.876, 0.58 * s + Math.sin(a) * 0.07]); }))),

    // ---------------------------------------------------------------------------------- Front and back
    'lower-grilles': () => {
        const mouth = (centre, half, low, high) => (u, v) => { const y = mix(low, high, v); return front(centre + (u - 0.5) * 2 * half(y), y, 0.009); };
        const rim = (at) => pipe('trim', 0.0045, [[0, 0], [0.25, 0], [0.5, 0], [0.75, 0], [1, 0], [1, 0.5], [1, 1], [0.75, 1], [0.5, 1], [0.25, 1], [0, 1], [0, 0.5], [0, 0]].map((p) => at(...p)), 5);
        const middle = mouth(0, () => 0.366, 0.274, 0.382);
        return one([1.0, -0.1, 0], mesh('dark', middle, 30, 7), rim(middle), SIDES.map((s) => {
            const corner = mouth(0.566 * s, (y) => 0.094 + (y - 0.26) * 0.44, 0.274, 0.409);
            return [mesh('dark', corner, 11, 8), rim(corner)];
        }));
    },
    'number-plates': () => [piece([1.15, 0.1, 0], plate('lamp', [2.374, 0.42], null, 0.034)), piece([-0.95, 0.15, 0], plate('fuel', [skin.noseX(0, -1, 0.793) - 0.006, 0.793], -0.27, 0.016))],
    badges: () => one([-0.7, 0.75, 0], leaper(-0.078, 0.925), lettering('dark', 'JAGUAR', [-0.088, 0.8905], [0.016, 0.014, 0.0155], 0.0026, 0.0095), lettering('alloy', 'XF', [0.338, 0.752], [0.034, 0.03, 0.01], 0.006, 0.003)),
    'boot-latch': () => [piece([-0.55, 0.45, 0],
        box('steel', [0.045, 0.06, 0.075], [-2.462, 0.722, 0]), box('plastic', [0.04, 0.045, 0.06], [-2.458, 0.726, 0.066]), box('plastic', [0.02, 0.018, 0.024], [-2.434, 0.735, 0.08]),
        SIDES.map((s) => box('dark', [0.026, 0.026, 0.01], [-2.462, 0.689, 0.016 * s])), box('dark', [0.018, 0.008, 0.024], [-2.462, 0.697, 0]), bolts([[-2.438, 0.742, 0.026], [-2.438, 0.742, -0.026]], 'x', 0.007),
        pipe('trim', 0.003, [[-2.424, 0.735, 0.08], [-2.4, 0.78, 0.12], [-2.38, 0.86, 0.3]], 5)),
    piece([-0.5, -0.1, 0], pipe('steel', 0.005, [[-2.462, 0.635, -0.02], [-2.462, 0.672, -0.02], [-2.462, 0.683, -0.01], [-2.462, 0.683, 0.01], [-2.462, 0.672, 0.02], [-2.462, 0.635, 0.02]], 7), box('steel', [0.04, 0.005, 0.09], [-2.462, 0.633, 0]), bolts([[-2.462, 0.639, 0.036], [-2.462, 0.639, -0.036]], 'y', 0.006))],
    'bumper-brackets': () => SIDES.flatMap((s) => [
        piece([0.4, 0.05, 0.5 * s], inside('plastic', [1.89, 1.93], [0.4, 0.655], s), inside('plastic', [1.84, 1.89], [0.56, 0.655], s),
            teeth([0.42, 0.47, 0.52, 0.57, 0.62].map((y) => [1.897, y]), s), bolts([[1.86, 0.6], [1.915, 0.638]].map(([x, y]) => { const [a, b, z] = skin.side(x, y, -0.022); return [a, b, z * s]; }), 'z', 0.007)),
        piece([-0.45, 0.1, 0.45 * s], inside('plastic', [-2.3, -2.012], [0.745, 0.785], s), inside('plastic', [-2.05, -2.012], [0.5, 0.745], s),
            teeth([-2.27, -2.21, -2.15, -2.09].map((x) => [x, 0.778]), s), teeth([0.53, 0.59, 0.65, 0.71].map((y) => [-2.018, y]), s), bolts([[-2.24, 0.758], [-2.12, 0.758], [-2.035, 0.56]].map(([x, y]) => { const [a, b, z] = skin.side(x, y, -0.022); return [a, b, z * s]; }), 'z', 0.007)),
    ]),

    // ---------------------------------------------------------------------------------- Sides
    'wing-vent-trims': both((s) => piece([0.05, 0.1, 0.65 * s],
        pipe('alloy', 0.0062, [[1.042, 0.712], [0.918, 0.712], [0.963, 0.39], [0.995, 0.39], [1.042, 0.712]].map(([x, y]) => { const [a, b, z] = skin.side(x, y, 0.0055); return [a, b, z * s]; }), 8),
        [[0.935, 0.69], [1.025, 0.69], [0.945, 0.55], [1.012, 0.55], [0.979, 0.4]].map(([x, y]) => { const [a, b, z] = skin.side(x, y, -0.008); return box('plastic', [0.012, 0.014, 0.018], [a, b, z * s]); }))),
    'wheel-arch-liners': () => Object.values(AXLE).flatMap((axle) => SIDES.map((s) => piece([0, -0.12, 0.5 * s], [1, -1].map((end) => {
        const edge = (y) => skin.side(axle + end * 0.387, y)[2] - 0.006;
        const x = axle + end * 0.383;
        return [
            sheet('trim', (u, v) => { const y = mix(0.174, 0.35, v); return [x + end * (u === 0 || u === 1 ? 0.012 : 0) - end * 0.004 * Math.abs(Math.sin(u * Math.PI * 3)), y, mix(0.665, edge(y), u) * s]; }, 12, 3),
            [[0.2, 0.7], [0.2, 0.84], [0.32, 0.7], [0.32, 0.86]].map(([y, z]) => cyl('rubber', 0.009, 0.005, 'x', [x - end * 0.004, y, z * s], 0.009, 8)),
        ];
    })))),
    sills: both((s) => piece([0, -0.15, 0.6 * s],
        sheet('trim', (u, v) => {
            const [out, high] = through([[0, -0.012, 0.171], [0.12, 0.004, 0.171], [0.6, 0.007, 0.222], [0.68, 0.003, 0.229], [0.9, 0.004, 0.258], [1, -0.012, 0.264]], v);
            const [x, y, z] = skin.side(mix(-1.005, 1.095, u), high, out);
            return [x, y, z * s];
        }, 24, 16),
        [-0.85, -0.5, -0.15, 0.2, 0.55, 0.9].map((x) => box('plastic', [0.03, 0.012, 0.02], [x, 0.25, 0.886 * s])))),
    'window-rubbers': both((s) => piece([0, 0.42, 0.7 * s], [[skin.DOOR.split + 0.01, 0.765], [-1.27, skin.DOOR.split - 0.01]].map(([back, ahead]) => sheet('rubber', (u, v) => {
        const [f, out] = through([[0, 0.012, 0.003], [0.3, 0.02, 0.0065], [0.7, 0.04, 0.006], [1, 0.055, 0.001]], v);
        const [x, y, z] = skin.house(mix(back, ahead, u), f, out);
        return [x, y, z * s];
    }, 14, 6)))),
    'door-hinges': both((s) => piece([0.1, 0.15, 0.55 * s], DOORS.flatMap(([x, heights]) => heights.map((y) => [
        cyl('steel', 0.008, 0.07, 'y', [x, y, 0.893 * s], 0.008, 10), box('dark', [0.055, 0.055, 0.006], [x - 0.033, y, 0.884 * s]), box('dark', [0.008, 0.055, 0.036], [x + 0.01, y, 0.872 * s]), box('dark', [0.04, 0.055, 0.006], [x + 0.03, y, 0.857 * s]),
        bolts([-0.016, 0.016].flatMap((o) => [[x - 0.042, y + o, 0.879 * s], [x + 0.036, y + o, 0.862 * s]]), 'z', 0.007),
    ])))),
    'door-check-straps': both((s) => piece([-0.05, 0.05, 0.42 * s], DOORS.map(([x]) => [
        bar('steel', [x + 0.03, 0.615], [x - 0.13, 0.615], 0.018, 0.005, 0.87 * s), box('steel', [0.006, 0.045, 0.03], [x + 0.034, 0.615, 0.87 * s]), cyl('steel', 0.006, 0.032, 'y', [x + 0.024, 0.615, 0.87 * s], 0.006, 8),
        box('plastic', [0.045, 0.05, 0.034], [x - 0.05, 0.615, 0.87 * s]), cyl('rubber', 0.013, 0.01, 'x', [x - 0.128, 0.615, 0.87 * s], 0.013, 10),
        bolts([0.594, 0.636].map((y) => [x - 0.023, y, 0.87 * s]), 'x', 0.006),
    ]))),
    'wheel-caps': () => Object.values(AXLE).flatMap((axle) => SIDES.map((s) => piece([0, 0, 1.3 * s],
        turned('alloy', [[0.0305, -0.004], [0.0305, 0.01], [0.028, 0.0135], [0.025, 0.013]].map(([r, d]) => [r, d * s]), 'z', [axle, WHEEL_RADIUS, 0.872 * s], 24),
        turned('dark', [[0.0252, 0.0125], [0.015, 0.0145], [0, 0.015]].map(([r, d]) => [r, d * s]), 'z', [axle, WHEEL_RADIUS, 0.872 * s], 24)))),

    // ---------------------------------------------------------------------------------- Roof and filler
    aerial: () => {
        const roof = skin.house(-1.1, 1)[1];
        const gasket = cyl('rubber', 0.03, 0.005, 'y', [0, 0, 0], 0.028, 24);
        gasket.geometry.scale(3.05, 1, 1).rotateZ(0.13).translate(-1.1, roof + 0.002, 0);
        return one([-0.05, 0.6, 0], gasket, box('steel', [0.075, 0.004, 0.044], [-1.1, roof - 0.012, 0]), cyl('steel', 0.007, 0.026, 'y', [-1.1, roof - 0.018, 0], 0.007, 10), cyl('steel', 0.013, 0.007, 'y', [-1.1, roof - 0.018, 0], 0.013, 6),
            box('plastic', [0.05, 0.016, 0.036], [-1.155, roof - 0.03, 0]), SIDES.map((s) => [box(s > 0 ? 'air' : 'coolant', [0.02, 0.01, 0.011], [-1.188, roof - 0.031, 0.009 * s]),
                pipe('trim', 0.0028, [[-1.196, roof - 0.031, 0.009 * s], [-1.23, roof - 0.045, 0.04 * s + 0.03], [-1.25, 1.315, 0.3 + 0.008 * s]], 5)]));
    },
    'fuel-flap-actuator': () => one([-0.2, 0.15, 0.5],
        box('plastic', [0.055, 0.036, 0.034], [-1.735, 0.87, 0.862]), cyl('plastic', 0.012, 0.02, 'x', [-1.7, 0.87, 0.868], 0.012, 12), cyl('steel', 0.0045, 0.03, 'x', [-1.68, 0.87, 0.868], 0.0045, 8), ring('rubber', 0.012, 0.003, 'x', [-1.692, 0.87, 0.868]),
        box('plastic', [0.02, 0.018, 0.02], [-1.77, 0.862, 0.858]), SIDES.map((s) => box('plastic', [0.02, 0.012, 0.006], [-1.735, 0.87 + 0.023 * s, 0.868])), pipe('trim', 0.003, [[-1.78, 0.862, 0.856], [-1.82, 0.84, 0.82], [-1.86, 0.78, 0.76]], 5)),
    // On the wiper arms, not the bonnet: the arms are sold with the jets fitted. Same line as `wipers` in details.js.
    'washer-jets': () => one([0.12, 1.1, 0], [[0.45, 0.02], [-0.35, -0.42]].map(([z, tip]) => {
        const at = (x, side, out) => [x + out * 0.4, 1.09 + (0.95 - x) * 0.48 + out, side];
        const mid = (z + tip) / 2 - 0.05;
        return [pipe('rubber', 0.0025, [[1.03, 1.035, z], at(0.93, z - 0.12, 0.009), at(0.875, mid + 0.03, 0.009)], 6),
            [0.35, 0.8].map((f) => { const p = at(0.93 - 0.07 * f, z - 0.12 + (mid - z + 0.12) * f, 0.011); return [box('plastic', [0.016, 0.01, 0.026], p), box('steel', [0.004, 0.004, 0.004], [p[0] + 0.004, p[1] + 0.006, p[2]])]; })];
    })),
    'headlight-washers': () => SIDES.map((s) => {
        const [x, y, z] = skin.side(2.2, 0.56);
        return piece([0.55, 0.12, 0.2 * s],
            sheet('paint', (u, v) => { const [a, b, c] = skin.side(2.165 + u * 0.07, 0.54 + v * 0.04, 0.004); return [a, b, c * s]; }, 6, 4, true),
            cyl('plastic', 0.015, 0.11, 'x', [x - 0.075, y, (z - 0.03) * s], 0.015, 16), cyl('steel', 0.009, 0.04, 'x', [x - 0.01, y, (z - 0.03) * s], 0.009, 12),
            box('dark', [0.014, 0.018, 0.04], [x + 0.008, y, (z - 0.03) * s]), pipe('rubber', 0.006, [[x - 0.13, y, (z - 0.03) * s], [2.04, 0.5, 0.7 * s], [2.02, 0.44, 0.66 * s]]));
    }),
};
