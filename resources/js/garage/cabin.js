// The inside of the car: linings, heater housing, vents, switches, and what's fitted to the seats and mirrors.
// Same rules as mechanics.js: the right kind of thing in roughly the right place.

import { skin } from './body';
import { ball, bolts, box, cyl, pipe, piece, ring, sheet } from './shapes';

const SIDES = [1, -1];
const FRONT_SEATS = [0.38, -0.38];
const VENTS = [0.62, 0.14, -0.14, -0.62];
const one = (explode, ...shapes) => [piece(explode, ...shapes)];
const row = (count, build) => Array.from({ length: count }, (_, i) => build(i));
const mix = (a, b, t) => a + (b - a) * t;

/** A block with softened edges, with far fewer points in it than a rounded box. */
const soft = (look, [l, h, w], [x, y, z]) => sheet(look, (u, v) => {
    const round = (n) => Math.sign(n) * Math.abs(n) ** 0.3 / 2;
    const [a, b] = [u * Math.PI * 2, (v - 0.5) * Math.PI];
    return [x + l * 2 * round(Math.cos(b)) * round(Math.cos(a)), y + h * 2 * round(Math.cos(b)) * round(Math.sin(a)), z + w * round(Math.sin(b))];
}, 16, 6);

/** Turns shapes drawn round the origin by `angle` about the z axis, then moves them to [x, y, z]. */
const tilted = (angle, [x, y, z], ...shapes) => shapes.flat(Infinity).map((s) => {
    s.geometry.rotateZ(angle).translate(x, y, z);
    return s;
});

/** A flat strap through a list of points, `width` wide from front to back or side to side. */
const strap = (look, width, points, [wx, wy, wz]) => sheet(look, (u, v) => {
    const [x, y, z] = points[Math.round(u * (points.length - 1))];
    const w = (v - 0.5) * width;
    return [x + wx * w, y + wy * w, z + wz * w];
}, points.length - 1, 1);

// A door card from bottom to top: [height, distance from the middle of the car]. The pocket bulges into the cabin
// and the top rolls outwards to meet the window.
const CARD = [[0.33, 0.8], [0.35, 0.766], [0.46, 0.756], [0.49, 0.764], [0.51, 0.785], [0.7, 0.787], [0.88, 0.785], [0.92, 0.795], [0.945, 0.815], [0.958, 0.85]];
const doorCard = (back, front, s) => sheet('trim', (u, v) => {
    const [y, z] = CARD[Math.round(v * (CARD.length - 1))];
    return [mix(back(y), front, u), y, z * s];
}, 6, CARD.length - 1);

// The carpet's height along the car, from the pedals back to the rear seat, and its shape from the tunnel to the sill.
const FLOOR = [[0.905, 0.45], [0.86, 0.35], [0.81, 0.255], [0.77, 0.236], [0.3, 0.234], [-0.25, 0.234], [-0.58, 0.236], [-0.605, 0.26], [-0.612, 0.42]];
const ACROSS = [[0, 0.488], [0.17, 0.488], [0.198, 0.465], [0.204, 0.26], [0.23, 0], [0.5, 0], [0.74, 0], [0.785, 0.29]];

// The boot's side lining, seen from above: it steps in round the rear suspension.
const BOOT_SIDE = [[-1.35, 0.46], [-1.66, 0.46], [-1.72, 0.5], [-1.76, 0.59], [-1.84, 0.615], [-2.1, 0.62], [-2.26, 0.59], [-2.33, 0.54]];

/** One lap belt buckle standing up out of the rear seat. */
const buckle = (x, y, z) => [box('trim', [0.028, 0.075, 0.034], [x, y, z]), box('lampRed', [0.02, 0.006, 0.024], [x, y + 0.038, z])];

/** A small motor with a plug and a lever, on the end (axis z) or the cabin side (axis x) of the heater box. */
const flapMotor = ([x, y, z], axis) => {
    const flat = (a, b, thick) => (axis === 'z' ? [a, b, thick] : [thick, b, a]);
    const face = axis === 'z' ? [0, 0, 0.017] : [-0.017, 0, 0];
    const at = (a, b) => (axis === 'z' ? [x + a + face[0], y + b, z + face[2]] : [x + face[0], y + b, z + a]);
    return [
        box('plastic', flat(0.058, 0.044, 0.028), [x, y, z]), box('dark', flat(0.02, 0.018, 0.02), axis === 'z' ? [x - 0.036, y - 0.008, z] : [x, y - 0.008, z - 0.036]),
        cyl('lamp', 0.011, 0.008, axis, at(0.012, 0.004), 0.011, 12), box('lamp', flat(0.012, 0.045, 0.004), at(0.012, 0.022)),
        bolts([at(-0.022, 0.016), at(0.022, -0.016)], axis, 0.004),
    ];
};

export const cabinParts = {
    // ---------------------------------------------------------------------------------- Linings
    'door-cards': () => SIDES.flatMap((s) => [
        piece([0.05, 0.05, 0.42 * s],
            doorCard(() => -0.235, 0.83, s),
            box('leather', [0.66, 0.15, 0.01], [0.33, 0.78, 0.782 * s]), soft('leather', [0.5, 0.065, 0.075], [0.23, 0.635, 0.752 * s]),
            soft('plastic', [0.44, 0.1, 0.02], [0.2, 0.42, 0.748 * s]), box('belt', [0.42, 0.004, 0.012], [0.2, 0.4715, 0.75 * s]),
            cyl('dark', 0.08, 0.006, 'z', [0.62, 0.44, 0.754 * s], 0.08, 28), row(5, (i) => box('steel', [0.12, 0.003, 0.004], [0.62, 0.41 + i * 0.015, 0.75 * s])),
            soft('alloy', [0.12, 0.022, 0.012], [0.52, 0.8, 0.772 * s]), box('dark', [0.15, 0.045, 0.004], [0.52, 0.8, 0.776 * s])),
        piece([-0.05, 0.05, 0.42 * s],
            doorCard((y) => skin.doorBack(y) + 0.09, -0.325, s),
            box('leather', [0.56, 0.15, 0.01], [-0.67, 0.78, 0.782 * s]), soft('leather', [0.42, 0.065, 0.075], [-0.62, 0.635, 0.752 * s]),
            soft('plastic', [0.34, 0.1, 0.02], [-0.56, 0.42, 0.748 * s]), box('belt', [0.32, 0.004, 0.012], [-0.56, 0.4715, 0.75 * s]),
            soft('alloy', [0.12, 0.022, 0.012], [-0.5, 0.8, 0.772 * s]), box('dark', [0.15, 0.045, 0.004], [-0.5, 0.8, 0.776 * s])),
    ]),
    headlining: () => {
        const at = (u, f) => skin.house(mix(-1.29, 0.185 + (f - 0.63) * 0.2, u), f, -0.03);
        return one([0, 0.5, 0], sheet('lamp', (u, v) => at(u, 0.63 + v * 0.37), 18, 9, true), SIDES.map((s) => pipe('steel', 0.005, row(7, (i) => { const [x, y, z] = at(i / 6, 0.63); return [x, y, z * s]; }), 5)));
    },
    'sun-visors': () => SIDES.map((s) => {
        // Folded up against the roof, so they follow its curve. The mirror is on the upper side.
        const at = (x, f, out) => { const [a, b, c] = skin.house(x, f, out); return [a, b, c * s]; };
        const flap = (look, x0, x1, f0, f1, out) => sheet(look, (u, v) => at(mix(x0, x1, u), mix(f0, f1, v), out), 3, 8);
        const [x0, x1, f0, f1] = [0.035, 0.195, 0.675, 0.875];
        const rim = [[x0, f0 + 0.01], [x0, f1 - 0.01], [x0 + 0.01, f1], [x1 - 0.01, f1], [x1, f1 - 0.01], [x1, f0 + 0.01], [x1 - 0.01, f0], [x0 + 0.01, f0], [x0, f0 + 0.01]];
        return piece([0.05, 0.36, 0.12 * s],
            flap('leather', x0, x1, f0, f1, -0.049), flap('leather', x0, x1, f0, f1, -0.063), pipe('leather', 0.0085, rim.map(([x, f]) => at(x, f, -0.056)), 6),
            flap('dark', 0.075, 0.17, 0.72, 0.82, -0.0475), flap('glass', 0.085, 0.16, 0.73, 0.81, -0.046),
            pipe('plastic', 0.005, [at(0.195, 0.668, -0.036), at(0.197, 0.685, -0.054), at(0.196, 0.73, -0.056)], 6), box('plastic', [0.02, 0.014, 0.024], at(0.195, 0.89, -0.045)));
    }),
    carpets: () => one([0, 0.12, 0],
        sheet('trim', (u, v) => {
            const [x, floor] = FLOOR[Math.round(u * (FLOOR.length - 1))];
            const [z, y] = ACROSS[Math.round(v * (ACROSS.length - 1))];
            return [x, Math.max(floor, y), z];
        }, FLOOR.length - 1, ACROSS.length - 1, true),
        SIDES.flatMap((s) => [[0.41, 0.46], [-0.42, 0.28]].map(([x, l]) => [box('dark', [l, 0.008, 0.42], [x, 0.242, 0.48 * s]), box('plastic', [l - 0.04, 0.003, 0.38], [x, 0.2475, 0.48 * s])]))),
    footrest: () => one([-0.15, 0.3, 0.05], tilted(1.117, [0.857, 0.352, 0.255], box('plastic', [0.2, 0.02, 0.085], [0, 0.014, 0]), box('plastic', [0.03, 0.012, 0.085], [-0.098, 0.006, 0]), row(7, (i) => box('rubber', [0.012, 0.006, 0.072], [-0.081 + i * 0.027, 0.026, 0])))),
    'parcel-shelf': () => {
        const at = (u, v) => { const t = v * 2 - 1; return [mix(-1.33, -1.97, u), 1.048 + Math.abs(t) ** 8 * 0.012 + u ** 6 * 0.008, t * mix(0.74, 0.58, u)]; };
        return one([-0.1, 0.48, 0], sheet('trim', at, 8, 16), box('trim', [0.012, 0.035, 1.46], [-1.327, 1.034, 0]),
            [0.56, 0.12, -0.56].map((z) => [box('plastic', [0.03, 0.01, 0.075], [-1.372, 1.052, z]), box('belt', [0.01, 0.003, 0.055], [-1.372, 1.0575, z])]));
    },
    'boot-liner': () => one([-0.3, 0.3, 0],
        sheet('trim', (u, v) => { const [x, z] = BOOT_SIDE[Math.round(u * 7)]; return [x, 0.572 + v * 0.36, z + v ** 3 * 0.02]; }, 7, 5, true),
        sheet('trim', (u, v) => [-1.348 + v * 0.02, 0.572 + v * 0.42, (u - 0.5) * 0.92], 4, 1),
        box('plastic', [0.6, 0.014, 1.08], [-2.04, 0.568, 0]), box('plastic', [0.4, 0.014, 0.9], [-1.545, 0.568, 0]),
        box('steel', [0.03, 0.004, 0.1], [-2.27, 0.577, 0]), box('belt', [0.018, 0.005, 0.07], [-2.268, 0.578, 0]),
        // The panel in front of the boot fuse box.
        box('plastic', [0.2, 0.22, 0.006], [-1.96, 0.7, 0.616]), box('dark', [0.04, 0.012, 0.008], [-1.96, 0.79, 0.613])),

    // ---------------------------------------------------------------------------------- Heating and air
    'dash-vents': () => VENTS.map((z, i) => piece([-0.24, 0.55, z * 0.5],
        // Half open: the frame rolls round its long axis to show the slats.
        tilted(-0.45, [0.476, 0.907, z], box('alloy', [0.026, 0.005, 0.124], [0, 0.0215, 0]), box('alloy', [0.026, 0.005, 0.124], [0, -0.0215, 0]), SIDES.map((s) => box('alloy', [0.026, 0.046, 0.005], [0, 0, 0.0595 * s])),
            [-0.009, 0.004].map((y) => box('dark', [0.02, 0.003, 0.114], [0, y, 0])), row(5, (n) => box('belt', [0.012, 0.038, 0.002], [0.006, 0, (n - 2) * 0.022])), box('steel', [0.008, 0.012, 0.014], [-0.011, -0.003, 0])),
        SIDES.map((s) => cyl('steel', 0.004, 0.012, 'z', [0.476, 0.907, z + 0.066 * s], 0.004, 8)),
        // The small motor that turns it.
        box('plastic', [0.034, 0.03, 0.02], [0.524, 0.907, z + (i % 2 ? 0.075 : -0.075)]), cyl('lamp', 0.012, 0.005, 'z', [0.51, 0.907, z + (i % 2 ? 0.063 : -0.063)], 0.012, 12))),
    'rear-vents': () => one([-0.38, 0.25, 0], box('dark', [0.012, 0.058, 0.14], [-0.076, 0.585, 0]), SIDES.map((s) => [
        box('steel', [0.004, 0.004, 0.06], [-0.083, 0.609, 0.034 * s]), box('steel', [0.004, 0.004, 0.06], [-0.083, 0.561, 0.034 * s]), [0.006, 0.062].map((z) => box('steel', [0.004, 0.05, 0.003], [-0.083, 0.585, z * s])),
        row(4, (i) => box('plastic', [0.008, 0.002, 0.056], [-0.083, 0.57 + i * 0.01, 0.034 * s])), box('alloy', [0.008, 0.008, 0.01], [-0.087, 0.585, 0.034 * s])])),
    'heater-box': () => one([0.12, 0.36, -0.12],
        box('plastic', [0.17, 0.2, 0.5], [0.79, 0.695, 0.04], 0.025), box('plastic', [0.13, 0.05, 0.4], [0.785, 0.812, 0.04]),
        // The seam where the two halves clip together, and stiffening ribs.
        box('dark', [0.176, 0.21, 0.006], [0.79, 0.695, 0.04]), row(6, (i) => box('plastic', [0.176, 0.17, 0.004], [0.79, 0.695, -0.17 + i * 0.084])),
        bolts([0.61, 0.7, 0.785].map((y) => [0.7, y, 0.046]), 'x', 0.006),
        // The round housing for the fan, its outlet and the air intake above it.
        cyl('plastic', 0.104, 0.165, 'y', [0.76, 0.75, -0.36], 0.104, 28), ring('dark', 0.104, 0.004, 'y', [0.76, 0.75, -0.36]), box('plastic', [0.1, 0.13, 0.17], [0.8, 0.745, -0.27]), box('plastic', [0.17, 0.05, 0.19], [0.845, 0.86, -0.37]),
        // Outlets for the footwells.
        SIDES.map((s) => box('dark', [0.06, 0.03, 0.08], [0.745, 0.585, 0.04 + 0.16 * s]))),
    'air-ducts': () => one([-0.05, 0.42, 0],
        SIDES.map((s) => [
            pipe('dark', 0.027, [[0.76, 0.845, 0.05 * s], [0.68, 0.87, 0.09 * s], [0.61, 0.9, 0.135 * s], [0.55, 0.905, 0.14 * s]], 8),
            pipe('dark', 0.027, [[0.76, 0.845, 0.16 * s], [0.7, 0.858, 0.27 * s], [0.68, 0.858, 0.42 * s], [0.65, 0.875, 0.56 * s], [0.6, 0.9, 0.615 * s], [0.55, 0.905, 0.62 * s]], 8),
            [0.14, 0.62].map((z) => box('dark', [0.03, 0.05, 0.12], [0.538, 0.905, z * s])),
            pipe('dark', 0.022, [[0.745, 0.58, 0.04 + 0.16 * s], [0.72, 0.52, 0.04 + 0.2 * s], [0.69, 0.47, 0.04 + 0.21 * s]], 8)]),
        // Up to the windscreen, and back through the console to the rear vents.
        pipe('dark', 0.03, [[0.8, 0.83, 0], [0.815, 0.88, 0], [0.815, 0.94, 0]], 8), box('dark', [0.035, 0.022, 0.95], [0.815, 0.943, 0]),
        box('dark', [0.7, 0.026, 0.1], [0.3, 0.537, 0]), pipe('dark', 0.022, [[0.65, 0.54, 0], [0.7, 0.56, 0], [0.74, 0.61, 0]], 8), box('dark', [0.04, 0.05, 0.12], [-0.045, 0.568, 0])),
    'blend-motors': () => [
        piece([0, 0.32, 0.3], flapMotor([0.74, 0.755, 0.306], 'z'), flapMotor([0.82, 0.685, 0.306], 'z')),
        piece([-0.3, 0.26, 0], flapMotor([0.688, 0.65, -0.09], 'x'), flapMotor([0.688, 0.74, 0.13], 'x'))],
    'heater-drain': () => one([0, -0.3, 0.25], pipe('rubber', 0.011, [[0.71, 0.6, 0.225], [0.7, 0.5, 0.222], [0.7, 0.36, 0.215], [0.695, 0.29, 0.195], [0.69, 0.26, 0.16], [0.69, 0.235, 0.158]], 8),
        cyl('plastic', 0.015, 0.03, 'y', [0.711, 0.597, 0.225], 0.015, 12), ring('steel', 0.0125, 0.002, 'y', [0.707, 0.565, 0.225]), cyl('rubber', 0.022, 0.012, 'z', [0.694, 0.285, 0.192], 0.022, 16)),

    // ---------------------------------------------------------------------------------- Controls
    'control-panel': () => one([-0.3, 0.42, 0], tilted(-0.36, [0.47, 0.7, 0],
        box('trim', [0.022, 0.092, 0.22], [0, 0, 0]), box('alloy', [0.003, 0.086, 0.003], [-0.0115, 0, 0.104]), box('alloy', [0.003, 0.086, 0.003], [-0.0115, 0, -0.104]),
        cyl('alloy', 0.017, 0.018, 'x', [-0.018, 0.012, 0], 0.019, 20), ring('steel', 0.0215, 0.002, 'x', [-0.012, 0.012, 0]),
        SIDES.map((s) => [0.04, 0.066, 0.091].map((z) => [box('dark', [0.006, 0.018, 0.022], [-0.013, 0.026, z * s]), box('dark', [0.006, 0.018, 0.022], [-0.013, 0.002, z * s])])),
        row(7, (i) => box('dark', [0.006, 0.014, 0.025], [-0.013, -0.028, (i - 3) * 0.0285])), row(7, (i) => box('lamp', [0.001, 0.002, 0.008], [-0.0165, -0.028, (i - 3) * 0.0285])))),
    'column-switches': () => one([-0.1, 0.42, 0.25], soft('plastic', [0.03, 0.075, 0.1], [0.457, 0.838, 0.38]), SIDES.map((s) => [
        pipe('trim', 0.007, [[0.455, 0.845, 0.38 + 0.045 * s], [0.45, 0.85, 0.38 + 0.09 * s], [0.44, 0.858, 0.38 + 0.13 * s]], 8),
        pipe('trim', 0.0105, [[0.443, 0.856, 0.38 + 0.12 * s], [0.438, 0.86, 0.38 + 0.145 * s], [0.43, 0.865, 0.38 + 0.18 * s]], 10), ring('steel', 0.0108, 0.0015, 'z', [0.4355, 0.861, 0.38 + 0.157 * s]), ball('trim', 0.0105, [0.43, 0.865, 0.38 + 0.18 * s])]),
        box('dark', [0.024, 0.02, 0.05], [0.462, 0.793, 0.38])),
    'clock-spring': () => one([-0.22, 0.52, 0.18], cyl('plastic', 0.05, 0.004, 'x', [0.4385, 0.84, 0.38], 0.05, 28), cyl('lamp', 0.017, 0.022, 'x', [0.429, 0.84, 0.38], 0.017, 20),
        // The flat cable, wound like a watch spring.
        sheet('copper', (u, v) => { const a = u * Math.PI * 5; const r = 0.021 + u * 0.024; return [0.421 + v * 0.013, 0.84 + Math.sin(a) * r, 0.38 + Math.cos(a) * r]; }, 84, 1),
        sheet('plastic', (u, v) => [0.419 + v * 0.018, 0.84 + Math.sin(u * Math.PI * 2) * 0.049, 0.38 + Math.cos(u * Math.PI * 2) * 0.049], 28, 1), box('fuel', [0.014, 0.018, 0.026], [0.432, 0.784, 0.38]), box('plastic', [0.008, 0.02, 0.02], [0.436, 0.795, 0.38])),
    'shift-paddles': () => one([-0.2, 0.75, 0.02], SIDES.map((s) => [
        sheet('alloy', (u, v) => [0.414 + v * 0.004, 0.845 + (u - 0.42) * 0.11, 0.38 + (0.085 + v * (0.02 + Math.sin((0.08 + u * 0.9) * Math.PI) * 0.032)) * s], 10, 2),
        sheet('trim', (u, v) => [0.419 + v * 0.004, 0.845 + (u - 0.42) * 0.11, 0.38 + (0.085 + v * (0.02 + Math.sin((0.08 + u * 0.9) * Math.PI) * 0.032)) * s], 10, 2),
        box('trim', [0.016, 0.03, 0.035], [0.417, 0.845, 0.38 + 0.072 * s]), box('lamp', [0.001, 0.003, 0.012], [0.413, 0.85, 0.38 + 0.112 * s]), s === 1 && box('lamp', [0.001, 0.012, 0.003], [0.413, 0.85, 0.38 + 0.112 * s])].filter(Boolean))),
    'steering-lock': () => one([0.05, 0.1, 0.35], tilted(-0.31, [0.66, 0.753, 0.38], ring('steel', 0.026, 0.004, 'x', [-0.025, 0, 0]), ring('steel', 0.026, 0.004, 'x', [0.025, 0, 0]),
        box('alloy', [0.075, 0.03, 0.05], [0, -0.036, 0]), box('plastic', [0.1, 0.034, 0.046], [0.006, -0.066, 0]), box('dark', [0.022, 0.022, 0.03], [0.064, -0.066, 0]), bolts([[-0.028, -0.036, 0.029], [0.028, -0.036, 0.029]], 'z', 0.006))),
    'window-switches': () => [
        piece([0, 0.42, 0.28], box('dark', [0.21, 0.01, 0.062], [0.36, 0.669, 0.75]),
            [0.325, 0.375].flatMap((x) => SIDES.map((s) => [box('plastic', [0.034, 0.012, 0.022], [x, 0.678, 0.75 + 0.014 * s]), box('steel', [0.004, 0.004, 0.018], [x + 0.014, 0.684, 0.75 + 0.014 * s])])),
            cyl('plastic', 0.011, 0.014, 'y', [0.428, 0.68, 0.75], 0.009, 14), ring('steel', 0.0135, 0.0015, 'y', [0.428, 0.675, 0.75]), box('plastic', [0.02, 0.01, 0.04], [0.28, 0.677, 0.75])),
        ...[[0.36, -1], [-0.52, 1], [-0.52, -1]].map(([x, s]) => piece([0, 0.42, 0.28 * s], box('dark', [0.08, 0.01, 0.05], [x, 0.669, 0.75 * s]), box('plastic', [0.034, 0.012, 0.024], [x, 0.678, 0.75 * s]), box('steel', [0.004, 0.004, 0.02], [x + 0.014, 0.684, 0.75 * s])))],
    // Puddle lights: Jaguar's manual reaches them by taking the mirror glass out, so they sit in the bottom of the housing.
    'puddle-lights': () => SIDES.map((s) => piece([0.05, -0.15, 0.6 * s], box('dark', [0.045, 0.014, 0.03], [0.56, 0.975, 0.98 * s], 0.003),
        box('lamp', [0.038, 0.004, 0.022], [0.56, 0.967, 0.98 * s], 0.0015))),
    // Heated glass that darkens when the interior mirror tells it to, with the heater pad behind it.
    'mirror-glass': () => SIDES.map((s) => piece([-0.05, 0.2, 0.7 * s], box('glass', [0.004, 0.105, 0.155], [0.506, 1.035, 0.925 * s], 0.002),
        box('copper', [0.002, 0.095, 0.145], [0.5095, 1.035, 0.925 * s]))),
    'mirror-motors': () => SIDES.map((s) => piece([0.02, 0.3, 0.75 * s],
        // The motor that tilts the glass, then the one that folds the mirror in.
        cyl('dark', 0.036, 0.024, 'x', [0.535, 1.035, 0.93 * s], 0.036, 24), ring('steel', 0.029, 0.002, 'x', [0.521, 1.035, 0.93 * s]), cyl('steel', 0.006, 0.008, 'x', [0.519, 1.035, 0.93 * s], 0.006, 10),
        [[0.02, 0], [0, 0.02]].map(([y, z]) => cyl('lamp', 0.0055, 0.008, 'x', [0.519, 1.035 + y, (0.93 + z) * s], 0.0055, 10)), box('plastic', [0.02, 0.02, 0.028], [0.556, 1.032, 0.93 * s]),
        cyl('dark', 0.018, 0.045, 'y', [0.578, 1.03, 0.872 * s], 0.018, 16), cyl('steel', 0.021, 0.008, 'y', [0.578, 1.005, 0.872 * s], 0.021, 16),
        pipe('power', 0.0025, [[0.565, 1.032, 0.925 * s], [0.585, 1.01, 0.9 * s], [0.598, 0.985, 0.885 * s]], 5))),
    'accessory-sockets': () => one([-0.28, 0.34, -0.14], cyl('dark', 0.0135, 0.04, 'x', [-0.052, 0.523, 0], 0.0135, 16), ring('steel', 0.0145, 0.0025, 'x', [-0.073, 0.523, 0]), cyl('copper', 0.004, 0.006, 'x', [-0.074, 0.523, 0], 0.004, 8),
        cyl('dark', 0.0135, 0.05, 'y', [-0.025, 0.605, -0.045], 0.0135, 16), ring('steel', 0.0145, 0.0025, 'y', [-0.025, 0.63, -0.045]), cyl('copper', 0.004, 0.006, 'y', [-0.025, 0.63, -0.045], 0.004, 8)),
    'usb-aux-sockets': () => one([-0.1, 0.5, 0.18], box('plastic', [0.05, 0.03, 0.07], [-0.025, 0.612, 0.045]), box('steel', [0.008, 0.002, 0.016], [-0.025, 0.628, 0.032]), box('belt', [0.005, 0.003, 0.013], [-0.025, 0.6285, 0.032]), ring('steel', 0.0045, 0.0012, 'y', [-0.025, 0.628, 0.062]), cyl('belt', 0.0035, 0.003, 'y', [-0.025, 0.6275, 0.062], 0.0035, 10),
        pipe('trim', 0.0025, [[-0.02, 0.598, 0.05], [0.05, 0.575, 0.07], [0.25, 0.56, 0.08], [0.45, 0.6, 0.06]], 5)),

    // ---------------------------------------------------------------------------------- Seats
    'seat-runners': () => FRONT_SEATS.map((z) => piece([0, 0.18, z * 0.3],
        SIDES.map((s) => [box('dark', [0.5, 0.02, 0.036], [-0.02, 0.262, z + 0.17 * s]), box('steel', [0.42, 0.018, 0.022], [-0.02, 0.28, z + 0.17 * s]), [-0.255, 0.215].map((x) => box('dark', [0.03, 0.034, 0.05], [x, 0.255, z + 0.17 * s])),
            tilted(0.75, [0.1, 0.335, z + 0.17 * s], box('steel', [0.15, 0.022, 0.006], [0, 0, 0])), tilted(0.75, [-0.15, 0.335, z + 0.17 * s], box('steel', [0.15, 0.022, 0.006], [0, 0, 0])),
            box('dark', [0.44, 0.03, 0.012], [-0.02, 0.388, z + 0.17 * s])]),
        bolts([0.17, -0.17].flatMap((o) => [-0.255, 0.215].map((x) => [x, 0.276, z + o])), 'y', 0.009), [0.17, -0.2].map((x) => cyl('steel', 0.009, 0.34, 'z', [x, 0.386, z], 0.009, 10)))),
    'rear-seat-belts': () => [[0.56, 0.24], [0.12, -0.12], [-0.56, -0.24]].map(([z, to]) => {
        const lean = Math.sign(to - z);
        return piece([0.12, 0.5, z * 0.35],
            cyl('dark', 0.03, 0.055, 'z', [-1.41, 1.0, z], 0.03, 20), box('steel', [0.05, 0.07, 0.066], [-1.415, 0.995, z]),
            strap('plastic', 0.046, [[-1.385, 1.02, z], [-1.372, 1.062, z], [-1.33, 1.085, z], [-1.29, 1.116, z], [-1.2, 1.118, z], [-1.145, 1.08, z]], [0, 0, 1]),
            strap('plastic', 0.046, row(5, (i) => [-1.143 + (i / 4) ** 2 * 0.06, 1.08 - (i / 4) * 0.44, mix(z, to - 0.02 * lean, i / 4)]), [0, 0.42 * lean, 0.9]),
            box('steel', [0.004, 0.05, 0.03], [-1.084, 0.655, to]), buckle(-1.085, 0.612, to));
    }),
    'isofix-mounts': () => one([0.3, 0.42, 0], SIDES.flatMap((s) => [0.27, 0.53].map((z) => [pipe('steel', 0.004, [[-1.17, 0.608, (z - 0.02) * s], [-1.128, 0.608, (z - 0.02) * s], [-1.122, 0.608, z * s], [-1.128, 0.608, (z + 0.02) * s], [-1.17, 0.608, (z + 0.02) * s]], 6), box('plastic', [0.01, 0.034, 0.066], [-1.146, 0.612, z * s]), box('steel', [0.03, 0.02, 0.055], [-1.172, 0.608, z * s])]))),

    // ---------------------------------------------------------------------------------- Mirror and electronics
    'interior-mirror': () => one([0.05, 0.75, 0], box('trim', [0.03, 0.07, 0.22], [0.36, 1.2, 0], 0.02), box('glass', [0.005, 0.055, 0.2], [0.343, 1.2, 0]),
        pipe('dark', 0.008, [[0.372, 1.205, 0], [0.4, 1.225, 0], [0.425, 1.24, 0]]), box('dark', [0.004, 0.006, 0.02], [0.344, 1.168, 0]),
        // Its light sensors: one looks back past the glass, one looks forward through the windscreen.
        cyl('dark', 0.006, 0.004, 'x', [0.377, 1.19, 0.05], 0.006, 12)),
    // Two of the boxes ahead of the boot fuse box, placed from a photo with the side lining off.
    // The third, with fins, is `dual-battery-module` in modules.js.
    'boot-power-box': () => one([0.1, 0.3, 0.4], box('dark', [0.17, 0.14, 0.05], [-1.69, 0.83, 0.655], 0.008), box('trim', [0.15, 0.12, 0.004], [-1.69, 0.83, 0.629]),
        [[-1.66, 0.0045], [-1.7, 0.0045], [-1.725, 0.008]].map(([x, r]) => pipe('lampRed', r, [[x, 0.765, 0.65], [x - 0.02, 0.68, 0.655], [x - 0.09, 0.61, 0.56], [-1.93, 0.585, 0.48]], 8)), pipe('lampRed', 0.006, [[-1.775, 0.835, 0.65], [-1.83, 0.82, 0.648], [-1.92, 0.785, 0.655]], 8)),
    'gateway-module': () => one([-0.05, 0.42, 0.4], box('dark', [0.075, 0.11, 0.03], [-1.835, 0.835, 0.67], 0.004), box('lamp', [0.024, 0.085, 0.001], [-1.828, 0.83, 0.6545]), box('lampRed', [0.022, 0.03, 0.02], [-1.878, 0.86, 0.668])),

    // ---------------------------------------------------------------------------------- Climate, and the back of the car
    'sun-sensor': () => one([0.1, 0.6, 0], cyl('dark', 0.016, 0.008, 'y', [0.8, 0.964, 0], 0.016, 20), ball('glass', 0.012, [0.8, 0.968, 0], [1, 0.6, 1])),
    'air-quality-sensor': () => one([0.3, 0.45, 0.1], box('plastic', [0.034, 0.05, 0.02], [2.12, 0.79, 0.1], 0.004), box('lamp', [0.001, 0.022, 0.012], [2.138, 0.797, 0.1]), box('dark', [0.018, 0.016, 0.014], [2.12, 0.76, 0.1])),
    // Drawn from a photo of two of them: a black control unit on an alloy plate, with finned heating rods behind it.
    // It slides into the heater box from the passenger side.
    'electric-heater': () => one([-0.3, 0.3, -0.3], box('plastic', [0.034, 0.172, 0.03], [0.724, 0.695, -0.231], 0.004), box('alloy', [0.038, 0.178, 0.01], [0.724, 0.695, -0.212]),
        [0.625, 0.765].map((y) => [box('dark', [0.03, 0.006, 0.02], [0.724, y - 0.014, -0.255]), box('dark', [0.03, 0.006, 0.02], [0.724, y + 0.014, -0.255]), box('dark', [0.012, 0.024, 0.016], [0.724, y, -0.252])]),
        cyl('dark', 0.011, 0.024, 'z', [0.724, 0.695, -0.256], 0.011, 20), box('lamp', [0.001, 0.05, 0.02], [0.7065, 0.735, -0.231]),
        row(5, (i) => cyl('alloy', 0.005, 0.2, 'z', [0.724, 0.625 + i * 0.035, -0.107], 0.005, 10)), row(16, (i) => box('steel', [0.026, 0.162, 0.0015], [0.724, 0.695, -0.2 + i * 0.0125])), box('alloy', [0.032, 0.172, 0.006], [0.724, 0.695, -0.006]),
        pipe('lampRed', 0.005, [[0.716, 0.612, -0.244], [0.71, 0.59, -0.262], [0.72, 0.57, -0.3], [0.76, 0.56, -0.36]], 8), pipe('dark', 0.005, [[0.73, 0.612, -0.244], [0.726, 0.585, -0.262], [0.736, 0.562, -0.3], [0.775, 0.552, -0.36]], 8)),
    'cabin-air-vents': () => SIDES.map((s) => piece([-0.3, 0, 0.45 * s], box('trim', [0.13, 0.17, 0.014], [-2.13, 0.47, 0.77 * s], 0.003), row(4, (i) => box('rubber', [0.112, 0.033, 0.004], [-2.13, 0.411 + i * 0.039, 0.779 * s])))),
    'cross-car-beam': () => one([0.2, 0.8, 0], cyl('alloy', 0.026, 1.38, 'z', [0.68, 0.81, 0]), SIDES.map((s) => [box('alloy', [0.07, 0.1, 0.012], [0.68, 0.81, 0.695 * s], 0.003), bolts([[0.66, 0.84, 0.703 * s], [0.7, 0.78, 0.703 * s]], 'z', 0.007),
        pipe('alloy', 0.012, [[0.67, 0.8, 0.12 * s], [0.64, 0.68, 0.125 * s], [0.62, 0.5, 0.12 * s]], 8)]), box('alloy', [0.09, 0.05, 0.12], [0.64, 0.79, 0.38], 0.008), [0.3, 0.46].map((z) => box('alloy', [0.12, 0.012, 0.012], [0.62, 0.835, z], 0.002))),
    'child-seat-tethers': () => one([-0.1, 0.5, 0], [0.36, 0, -0.36].map((z) => [box('plastic', [0.06, 0.008, 0.06], [-1.52, 1.072, z], 0.003), pipe('steel', 0.004, [[-1.505, 1.076, z - 0.018], [-1.53, 1.088, z - 0.016], [-1.54, 1.09, z], [-1.53, 1.088, z + 0.016], [-1.505, 1.076, z + 0.018]], 6)])),
    'key-barrels': () => [piece([0, 0.1, 0.5], cyl('steel', 0.012, 0.02, 'z', [-0.1, 0.9, 0.915], 0.012, 20), box('dark', [0.012, 0.003, 0.002], [-0.1, 0.9, 0.926])), piece([-0.4, 0.1, 0], cyl('steel', 0.011, 0.02, 'x', [-2.485, 0.84, 0.22], 0.011, 20), box('dark', [0.002, 0.003, 0.012], [-2.496, 0.84, 0.22]))],
    'park-release': () => one([0.05, 0.75, -0.12], box('dark', [0.12, 0.012, 0.034], [0.03, 0.592, -0.045], 0.003), box('steel', [0.1, 0.01, 0.014], [0.03, 0.606, -0.045], 0.002), cyl('lamp', 0.007, 0.008, 'y', [-0.012, 0.614, -0.045], 0.007, 16), pipe('lampRed', 0.003, [[0.0, 0.612, -0.052], [0.015, 0.64, -0.048], [0.03, 0.612, -0.044]], 6),
        pipe('dark', 0.004, [[0.085, 0.595, -0.045], [0.25, 0.52, -0.12], [0.5, 0.49, -0.14], [0.66, 0.43, -0.1]], 8)),
    'smart-key': () => one([0, 0.6, 0.15], box('dark', [0.075, 0.016, 0.038], [0.375, 0.666, 0], 0.008), box('alloy', [0.077, 0.006, 0.04], [0.375, 0.668, 0], 0.003),
        [0.35, 0.375, 0.4].map((x) => cyl('trim', 0.006, 0.003, 'y', [x, 0.675, 0]))),
    'wheel-switches': () => one([-0.2, 0.45, 0.1], SIDES.map((s) => [box('dark', [0.012, 0.05, 0.06], [0.367, 0.845, 0.38 + 0.105 * s], 0.006),
        [-0.015, 0.015].map((d) => box('trim', [0.004, 0.01, 0.034], [0.36, 0.845 + d, 0.38 + 0.105 * s], 0.002))])),
    cupholders: () => one([0, 0.75, 0], box('dark', [0.19, 0.012, 0.1], [0.42, 0.644, 0], 0.004), [0.375, 0.465].map((x) => [ring('steel', 0.038, 0.003, 'y', [x, 0.652, 0]), cyl('belt', 0.036, 0.004, 'y', [x, 0.651, 0])])),
};
