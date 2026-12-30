// The body and cabin. The outside is two curved skins, the lower body and the glasshouse, cut into
// panels: each panel is an area of the skin, so neighbours always line up. The outline, windows, door
// lines, lights and grille follow measurements taken from the scale drawings in Jaguar's XF handbook
// (JJM 10 02 40 132), good to a centimetre or two. Curves the drawings don't show are by eye.

import { ball, box, cyl, pipe, piece, ring, sheet } from './shapes';

export const AXLE = { front: 1.5, rear: -1.41 };
export const WHEEL_RADIUS = 0.339;

const MIDDLE = -0.05;
const HALF_LENGTH = 2.48;
const HALF_WIDTH = 0.944;
const SILL = 0.17;
const ARCH = 0.385;
const SIDES = [1, -1];

/** A smooth curve through [x, value] pairs, given from the back of the car to the front. */
const curve = (keys) => (x) => {
    if (x <= keys[0][0]) return keys[0][1];
    for (let i = 1; i < keys.length; i++) {
        if (x <= keys[i][0]) {
            const [x0, y0] = keys[i - 1];
            const [x1, y1] = keys[i];
            const slope = (a, b) => (keys[b][1] - keys[a][1]) / (keys[b][0] - keys[a][0]);
            const m0 = i > 1 ? slope(i - 2, i) : slope(0, 1);
            const m1 = i < keys.length - 1 ? slope(i - 1, i + 1) : slope(i - 1, i);
            const h = x1 - x0;
            const t = (x - x0) / h;
            return (2 * t ** 3 - 3 * t ** 2 + 1) * y0 + (t ** 3 - 2 * t ** 2 + t) * h * m0
                + (-2 * t ** 3 + 3 * t ** 2) * y1 + (t ** 3 - t ** 2) * h * m1;
        }
    }
    return keys.at(-1)[1];
};

/** Where each side of the car turns over into the bonnet, windows or boot. */
const shoulder = curve([[-2.53, 0.985], [-2.2, 1.0], [-1.6, 1.008], [-1.31, 1.008], [-0.28, 0.98], [0.84, 0.94], [1.5, 0.885], [1.9, 0.815], [2.1, 0.77], [2.3, 0.705], [2.43, 0.66]]);
/** The middle of the car: along the bonnet and boot lid, and along the roof. */
const deck = curve([[-2.53, 0.99], [-2.49, 1.03], [-2.41, 1.054], [-2.3, 1.068], [-2.0, 1.108], [-0.5, 1.04], [1.0, 1.003], [1.3, 0.99], [1.665, 0.962], [1.949, 0.907], [2.197, 0.852], [2.35, 0.79], [2.43, 0.668]]);
const roofline = curve([[-2.06, 1.106], [-1.835, 1.186], [-1.588, 1.27], [-1.34, 1.342], [-1.0, 1.414], [-0.6, 1.456], [-0.35, 1.46], [-0.02, 1.434], [0.226, 1.38], [0.474, 1.297], [0.721, 1.187], [0.97, 1.065], [1.14, 1.0]]);

/** Half the width of the car at x: nearly straight sides, rounded off at the nose and tail. */
const halfWidth = (x) => HALF_WIDTH * Math.sqrt(Math.max(0, 1 - Math.abs((x - MIDDLE) / HALF_LENGTH) ** 9));

/** The nose and tail lean: how far each reaches at a given height. */
const noseReach = curve([[0.17, 2.4], [0.25, 2.398], [0.33, 2.355], [0.47, 2.365], [0.58, 2.343], [0.69, 2.306], [0.74, 2.27], [0.8, 2.225]]);
const tailReach = curve([[0.17, -2.48], [0.41, -2.541], [0.55, -2.556], [0.63, -2.515], [0.74, -2.504], [0.9, -2.462], [1.05, -2.45]]);
const lean = ([x, y, z]) => {
    if (x > 1.9) return [x + (noseReach(y) - 2.43) * ((x - 1.9) / 0.53), y, z];
    if (x < -2) return [x + (tailReach(y) + 2.53) * ((x + 2) / -0.53), y, z];
    return [x, y, z];
};

const bottom = (x) => Math.max(SILL, ...Object.values(AXLE).map((axle) =>
    Math.abs(x - axle) < ARCH ? WHEEL_RADIUS + Math.sqrt(ARCH ** 2 - (x - axle) ** 2) : 0));

/** Columns bunch up towards the ends of the car, where the body curves in. */
const along = (from, to, u) => {
    const angle = (x) => Math.asin(Math.max(-1, Math.min(1, (x - MIDDLE) / HALF_LENGTH)));
    return MIDDLE + HALF_LENGTH * Math.sin(angle(from) + (angle(to) - angle(from)) * u);
};

/** A point on the side of the car, by height. */
const sidePoint = (x, height, out = 0) => {
    const y = Math.max(bottom(x), Math.min(height, shoulder(x)));
    const h = (y - SILL) / (shoulder(x) - SILL);
    const tuck = h < 0.45 ? 0.07 * ((0.45 - h) / 0.45) ** 2 : 0.07 * ((h - 0.45) / 0.55) ** 2;
    return lean([x, y, halfWidth(x) * (1 - tuck) + out]);
};

/** The bonnet and boot lid: q runs from 0 at the shoulder to 1 in the middle of the car. */
const topPoint = (x, q, out = 0) => {
    const edge = halfWidth(x) * 0.93;
    const z = edge * (1 - q);
    const crown = edge > 0 ? 1 - (z / edge) ** 2.4 : 1;
    return lean([x, shoulder(x) + (deck(x) - shoulder(x)) * crown + out, z]);
};

/** The glasshouse: f runs from 0 at the windows' bottom edge, to 0.6 at the roof rail, to 1 mid-roof. */
const housePoint = (x, f, out = 0) => {
    const base = shoulder(x) + 0.004;
    const height = Math.max(0.01, roofline(x) - base);
    const up = Math.min(f / 0.6, 1) * 0.88 * height;
    const z = Math.min(halfWidth(x) * 0.93, 0.873) - 0.5 * up - 0.28 * up ** 2;
    if (f <= 0.6) return [x, base + up, z + out];
    const q = (f - 0.6) / 0.4;
    return [x, base + height * (0.88 + 0.12 * (1 - (1 - q) ** 2.6)) + out, z * (1 - q)];
};

/** How far forward (or back, with end = -1) the bumper reaches at a distance z off centre. */
const noseX = (z, end = 1, y = 0.45) => lean([MIDDLE + end * HALF_LENGTH * (1 - (Math.abs(z) / HALF_WIDTH) ** 2) ** (1 / 9), y, z])[0];

// ---------------------------------------------------------------------------------- Shut lines and edges
// Each gives x for a height on the side of the car, or for f on the glasshouse.
const frontWindow = { front: curve([[0, 0.84], [0.2, 0.72], [0.4, 0.55], [0.5, 0.24], [0.56, -0.02]]), back: (f) => -0.285 - f * 0.116 };
const rearWindow = { front: (f) => -0.4 - f * 0.1, back: curve([[0, -1.305], [0.25, -1.385], [0.4, -1.33], [0.5, -1.2], [0.56, -1.05]]) };
const doorBack = curve([[0.27, -0.84], [0.34, -0.92], [0.52, -1.01], [0.89, -1.216], [1.01, -1.305]]);
const DOOR = { front: 0.882, split: -0.275, bottom: 0.27 };
/** Edges of the bonnet and boot lid, as q on the top skin. */
const bonnetEdge = curve([[0.95, 0.085], [1.24, 0.1], [1.73, 0.195], [2.1, 0.33], [2.25, 0.35], [2.4, 0.12]]);
const bootEdge = curve([[-2.5, 0], [-2.4, 0.03], [-2.2, 0.2], [-2.0, 0.31]]);

/** The skin and its edges, for fitting smaller parts to them. */
export const skin = { side: sidePoint, top: topPoint, house: housePoint, noseX, frontWindow, rearWindow, doorBack, bootEdge, DOOR };

// ---------------------------------------------------------------------------------- Panels
const value = (edge, at) => (typeof edge === 'function' ? edge(at) : edge);

/** An area of a skin between two x edges and two heights. Edges can be numbers or lines from above. */
const panel = (point, density) => (look, back, front, low, high, out = 0) => {
    const length = Math.abs(value(front, low) - value(back, low));
    return sheet(look, (u, v) => {
        const at = low + (high - low) * v;
        return point(along(value(back, at), value(front, at), u), at, out);
    }, Math.ceil(length * density) + 6, 12, true);
};
const side = panel(sidePoint, 36);
const house = panel(housePoint, 24);

/** An area of a skin whose lower and upper edges change along the car: lights, bonnet, boot lid. */
const band = (point, density) => (look, back, front, low, high, out = 0) => sheet(look, (u, v) => {
    const x = along(back, front, u);
    return point(x, value(low, x) + (value(high, x) - value(low, x)) * v, out);
}, Math.ceil(Math.abs(front - back) * density) + 8, 10, true);
const top = band(topPoint, 26);
const strip = band(sidePoint, 40);

/** A panel on the very front (or back) of the car: `width(y)` is how far it goes each side of `centre`. */
const face = (look, centre, width, y0, y1, out, end = 1) => sheet(look, (u, v) => {
    const y = y0 + (y1 - y0) * v;
    const z = centre + (u - 0.5) * 2 * value(width, y);
    return [noseX(z, end, y) + end * out, y, z];
}, 24, 12);

// Dark flanges just behind the shut lines, so you can't see through the gaps.
const DEEP = -0.006;
const FLANGE = 0.016;
/** An upright gap on the side of the car at x (a number or a line), and a level one at height y. */
const uprightSeam = (x, low, high) => side('trim', (y) => value(x, y) - FLANGE, (y) => value(x, y) + FLANGE, low, high, DEEP);
const levelSeam = (back, front, y) => strip('trim', back, front, y - FLANGE, y + FLANGE, DEEP);
/** A gap along the bonnet or boot lid, where `edge` gives q. */
const topSeam = (back, front, edge) => top('trim', back, front, (x) => Math.max(0, edge(x) - 0.03), (x) => edge(x) + 0.02, DEEP);

/** A line drawn on the skin, on both sides of the car. */
const trimLine = (look, r, points) => SIDES.map((s) => pipe(look, r, points.map(([x, y, z]) => [x, y, z * s]), 6));

/** The plastic lining inside a pair of wheel arches: the curved roof and the inner wall. */
const archLiner = (axle) => {
    const point = (u, r, z) => [axle + Math.cos(Math.PI * u) * r, WHEEL_RADIUS + Math.sin(Math.PI * u) * r, z];
    return [
        sheet('trim', (u, v) => point(u, ARCH, 0.67 + v * 0.21), 24, 2, true),
        sheet('trim', (u, v) => point(u, 0.24 + v * (ARCH - 0.24), 0.67), 24, 2, true),
    ];
};

const GRILLE = { y: 0.618, height: 0.13, width: 0.342, corner: 0.1 };
const grilleWidth = (y) => {
    const past = Math.max(0, Math.abs(y - GRILLE.y) - (GRILLE.height - GRILLE.corner));
    return GRILLE.width - GRILLE.corner + Math.sqrt(Math.max(0, GRILLE.corner ** 2 - past ** 2)) + (y - GRILLE.y) * 0.08;
};

/** The chrome surround and mesh of the front grille. */
const grille = () => {
    const at = (z, y, out) => [noseX(z, 1, y) + out, y, z];
    const y = (t) => GRILLE.y + GRILLE.height * t;
    const steps = Array.from({ length: 17 }, (_, i) => Math.sin(((i / 8 - 1) * Math.PI) / 2));
    const edge = [at(0, y(-1), 0.016), ...steps.map((t) => at(grilleWidth(y(t)), y(t), 0.016)), at(0, y(1), 0.016), ...[...steps].reverse().map((t) => at(-grilleWidth(y(t)), y(t), 0.016))];
    return [
        face('dark', 0, grilleWidth, y(-1), y(1), 0.004),
        pipe('alloy', 0.011, [...edge, edge[0]], 8),
        ...[-0.75, -0.5, -0.25, 0, 0.25, 0.5, 0.75].map((t) => pipe('steel', 0.0028, [-1, -0.5, 0, 0.5, 1].map((u) => at(u * grilleWidth(y(t)), y(t), 0.01)), 5)),
        ...Array.from({ length: 13 }, (_, i) => (i - 6) * 0.049).map((z) => pipe('steel', 0.0028, [-0.8, 0, 0.8].map((t) => at(z, y(t), 0.01)), 5)),
        ball('alloy', 0.03, at(0, GRILLE.y, 0.012), [0.4, 1, 1]),
    ];
};

const HEADLIGHT = {
    low: curve([[1.86, 0.704], [2.01, 0.64], [2.2, 0.598], [2.385, 0.59]]),
    high: curve([[1.86, 0.71], [1.92, 0.738], [2.01, 0.75], [2.2, 0.716], [2.385, 0.64]]),
};
const TAIL_LIGHT = {
    low: curve([[-2.497, 0.82], [-2.35, 0.822], [-2.2, 0.85], [-2.06, 0.885]]),
    high: curve([[-2.497, 0.976], [-2.35, 0.98], [-2.2, 0.962], [-2.06, 0.892]]),
};

const seat = (x, z, width) => [
    box('leather', [0.5, 0.14, width], [x, 0.47, z], 0.05),
    box('leather', [0.14, 0.56, width], [x - 0.28, 0.78, z], 0.05),
    box('leather', [0.09, 0.16, width * 0.5], [x - 0.33, 1.13, z], 0.03),
];

export const bodyParts = {
    bonnet: () => [piece([0.1, 0.95, 0],
        top('paint', 0.95, 2.4, bonnetEdge, 1),
        trimLine('paint', 0.007, [1.12, 1.4, 1.7, 2.0, 2.2].map((x, i) => topPoint(x, 1 - (0.2 - i * 0.014) / (halfWidth(x) * 0.93), -0.002))))],

    'front-bumper': () => [piece([0.75, 0, 0],
        side('paint', 1.89, 2.43, SILL, 0.59), strip('paint', 1.96, 2.43, 0.59, shoulder),
        top('paint', 2.06, 2.4, 0, (x) => bonnetEdge(x) - 0.012), top('paint', 2.4, 2.43, 0, 1),
        grille(),
        face('trim', 0, 0.372, 0.268, 0.388, 0.005), SIDES.map((s) => face('trim', 0.566 * s, (y) => 0.1 + (y - 0.26) * 0.44, 0.268, 0.415, 0.005)),
        SIDES.map((s) => pipe('steel', 0.004, [0.42, 0.55, 0.7].map((z) => [noseX(z, 1, 0.34) + 0.01, 0.34, z * s]), 5)),
    )],

    'front-wings': () => [piece([0.1, 0.35, 0],
        side('paint', DOOR.front + 0.01, 1.88, SILL, 0.59), strip('paint', DOOR.front + 0.01, 1.95, 0.59, shoulder), top('paint', 0.95, 2.05, 0, (x) => bonnetEdge(x) - 0.01),
        topSeam(0.96, 2.38, bonnetEdge), top('trim', 2.04, 2.075, 0, 0.33, DEEP), uprightSeam(DOOR.front + 0.005, SILL, 0.93), uprightSeam(1.885, SILL, 0.59),
        // The vent behind the front wheel.
        side('trim', (y) => 0.965 - (y - 0.39) * 0.14, (y) => 0.995 + (y - 0.39) * 0.14, 0.39, 0.71, 0.003),
        trimLine('alloy', 0.004, [[1.042, 0.712], [0.918, 0.712], [0.963, 0.39], [0.995, 0.39], [1.042, 0.712]].map(([x, y]) => sidePoint(x, y, 0.005))),
        archLiner(AXLE.front))],

    doors: () => SIDES.map((s) => {
        const keep = (shape) => oneSide(shape, s);
        return piece([0, 0.1, 0.8 * s],
            keep(strip('paint', DOOR.split + 0.005, DOOR.front, DOOR.bottom, shoulder)),
            keep(side('paint', doorBack, DOOR.split - 0.005, DOOR.bottom, 0.985)),
            keep(uprightSeam(DOOR.split, DOOR.bottom, 0.975)),
            box('trim', [0.9, 0.5, 0.03], [0.3, 0.62, 0.85 * s], 0.012), box('trim', [0.62, 0.45, 0.03], [-0.62, 0.66, 0.85 * s], 0.012));
    }),
    mirrors: () => SIDES.map((s) => piece([0.1, 0.15, 1.0 * s],
        // A rounded housing, flat at the back where the glass sits, narrower towards the outside.
        sheet('paint', (u, v) => {
            const a = u * Math.PI * 2 * s;
            const size = Math.sqrt(1 - Math.min(v, 0.999) ** 2.4);
            const round = (n) => Math.sign(n) * Math.abs(n) ** 0.75;
            const out = round(Math.cos(a)) * size;
            return [0.5 + v * 0.17 - Math.max(0, out) * 0.03, 1.035 + round(Math.sin(a)) * size * (0.072 - out * 0.014), (0.935 + out * 0.1) * s];
        }, 32, 12),
        pipe('trim', 0.018, [[0.6, 0.985, 0.915 * s], [0.62, 0.968, 0.88 * s], [0.63, 0.962, 0.85 * s]]),
        box('steel', [0.006, 0.105, 0.155], [0.508, 1.035, 0.925 * s], 0.002))),
    'door-handles': () => SIDES.map((s) => piece([0, 0.1, 0.95 * s],
        [[-0.035, 0.893], [-1.01, 0.922]].map(([x, y]) => {
            const z = sidePoint(x, y)[2];
            return [box('paint', [0.23, 0.026, 0.02], [x, y, (z + 0.016) * s], 0.009), ball('trim', 0.05, [x + 0.01, y, (z - 0.004) * s], [1.3, 0.8, 0.12])];
        }))),

    'rear-wings': () => [piece([-0.15, 0.35, 0],
        side('paint', -2.0, (y) => doorBack(y) - 0.01, SILL, 0.985), strip('paint', -2.0, doorBack(0.985) - 0.01, 0.985, shoulder),
        topSeam(-2.5, -2.01, bootEdge), uprightSeam((y) => doorBack(y) - 0.005, 0.27, 0.985), uprightSeam(-2.005, SILL, 0.8), uprightSeam(-2.45, 0.66, 0.82),
        levelSeam(-2.46, -2.0, 0.798), levelSeam(-2.52, -2.44, 0.669),
        strip('paint', -2.447, -1.99, 0.8, shoulder), top('paint', -2.5, -2.0, 0, (x) => Math.max(0.001, bootEdge(x) - 0.012)), top('paint', -2.0, -1.3, 0, 0.3),
        archLiner(AXLE.rear))],

    'rear-bumper': () => [piece([-0.75, 0, 0],
        side('paint', -2.53, -2.01, SILL, 0.665), side('paint', -2.447, -2.01, 0.665, 0.795), face('trim', 0, (y) => 0.68 - (y - 0.19) * 0.5, 0.19, 0.42, 0.005, -1))],

    'boot-lid': () => [piece([-0.35, 0.75, 0],
        top('paint', -2.53, -2.0, bootEdge, 1), strip('paint', -2.53, -2.453, 0.672, shoulder),
        face('alloy', 0, 0.31, 0.883, 0.912, 0.008, -1), face('dark', 0, 0.27, 0.735, 0.85, 0.004, -1))],

    roof: () => [piece([0, 0.75, 0],
        house('paint', -1.31, (f) => 0.06 + f * 0.225, 0.645, 1), house('paint', -2.06, 1.1, 0.56, 0.64),
        house('paint', -2.06, rearWindow.back, 0, 0.56), house('paint', -2.06, -1.32, 0.64, 0.69), house('paint', frontWindow.front, 1.1, 0, 0.56),
        house('trim', rearWindow.front, frontWindow.back, 0, 0.56), house('trim', -2.04, 1.08, 0.625, 0.66, DEEP), house('trim', -1.33, -1.3, 0.65, 1, DEEP),
        ball('paint', 0.05, [-1.1, 1.405, 0], [1.6, 0.75, 0.4]))],

    glass: () => [piece([0, 1.05, 0],
        house('glass', (f) => 0.07 + f * 0.225, (f) => 0.52 + f * 0.62, 0.645, 1), house('glass', -2.05, -1.32, 0.695, 1),
        house('glass', frontWindow.back, frontWindow.front, 0.01, 0.555), house('glass', rearWindow.back, rearWindow.front, 0.01, 0.555),
        trimLine('trim', 0.011, [0.01, 0.2, 0.4, 0.555].map((f) => housePoint(-1.01 - f * 0.08, f, 0.002))),
        // The chrome line round the side windows.
        trimLine('alloy', 0.005, [...[0.8, 0.4, 0, -0.4, -0.8, -1.2].map((x) => housePoint(x, 0, 0.004)), ...[0.12, 0.25, 0.4, 0.5, 0.56].map((f) => housePoint(rearWindow.back(f), f, 0.004)),
            ...[-0.8, -0.4].map((x) => housePoint(x, 0.565, 0.004)), ...[0.56, 0.5, 0.4, 0.2, 0.03].map((f) => housePoint(frontWindow.front(f), f, 0.004))]))],

    headlights: () => [piece([0.6, 0.25, 0],
        strip('trim', 1.87, 2.38, HEADLIGHT.low, HEADLIGHT.high, 0.002),
        strip('glass', 1.87, 2.38, HEADLIGHT.low, HEADLIGHT.high, 0.014),
        // Daytime running light, then the two main lamps.
        trimLine('lamp', 0.007, [[1.93, 0.7], [2.05, 0.65], [2.2, 0.618], [2.33, 0.61]].map(([x, y]) => sidePoint(x, y, 0.008))),
        SIDES.flatMap((s) => [[2.12, 0.69, 0.036], [2.26, 0.655, 0.03]].map(([x, y, r]) => {
            const [a, b, c] = sidePoint(x, y);
            return ball('lamp', r, [a, b, c * s], [0.7, 1, 0.5]);
        })))],

    'tail-lights': () => [piece([-0.6, 0.2, 0],
        strip('lampRed', -2.497, -2.06, TAIL_LIGHT.low, TAIL_LIGHT.high, 0.005),
        trimLine('alloy', 0.005, [[-2.49, 0.898], [-2.4, 0.9], [-2.28, 0.9], [-2.16, 0.895]].map(([x, y]) => sidePoint(x, y, 0.008))))],

    // The rear fogs and a second pair of tail lights, in units on the boot lid either side of the chrome strip.
    'boot-lid-lights': () => SIDES.map((s) => piece([-0.6, 0.2, 0.15 * s],
        face('lampRed', 0.46 * s, 0.11, 0.86, 0.95, 0.006, -1), face('lamp', 0.42 * s, 0.035, 0.885, 0.91, 0.009, -1))),

    chassis: () => [piece([0, -0.12, 0],
        box('dark', [1.95, 0.02, 0.62], [-0.05, 0.215, 0.5]), box('dark', [1.95, 0.02, 0.62], [-0.05, 0.215, -0.5]),
        box('dark', [1.95, 0.02, 0.36], [-0.05, 0.47, 0]),
        box('dark', [1.95, 0.25, 0.02], [-0.05, 0.345, 0.18]), box('dark', [1.95, 0.25, 0.02], [-0.05, 0.345, -0.18]),
        box('dark', [0.85, 0.02, 1.0], [-1.98, 0.3, 0]), box('dark', [0.02, 0.62, 1.5], [0.93, 0.62, 0]),
        [1, -1].flatMap((s) => [
            oneSide(side('dark', -1.01, 1.1, SILL, 0.262), s),
            box('dark', [1.25, 0.12, 0.08], [1.55, 0.46, 0.52 * s]),
            box('dark', [1.35, 0.1, 0.08], [-1.65, 0.42, 0.52 * s]),
            cyl('dark', 0.1, 0.12, 'y', [1.47, 0.8, 0.6 * s]),
        ]),
    )],

    seats: () => [piece([0, 0.55, 0],
        seat(-0.02, 0.38, 0.5), seat(-0.02, -0.38, 0.5))],
    'rear-seat': () => [piece([-0.1, 0.6, 0],
        box('leather', [0.5, 0.15, 1.25], [-0.92, 0.52, 0], 0.05), box('leather', [0.14, 0.56, 1.25], [-1.22, 0.83, 0], 0.05),
        [0.4, -0.4].map((z) => box('leather', [0.08, 0.14, 0.24], [-1.27, 1.13, z], 0.03)))],

    dashboard: () => [piece([0.05, 0.6, 0],
        box('trim', [0.36, 0.24, 1.4], [0.68, 0.84, 0], 0.06),
        [0.62, 0.14, -0.14, -0.62].map((z) => box('steel', [0.012, 0.05, 0.13], [0.5, 0.9, z], 0.004)))],
    'centre-console': () => [piece([-0.05, 0.5, 0],
        box('trim', [0.72, 0.16, 0.2], [0.29, 0.56, 0], 0.03), box('leather', [0.28, 0.05, 0.19], [0.06, 0.665, 0], 0.02))],
    'steering-wheel': () => [piece([-0.12, 0.62, 0.1],
        ring('leather', 0.18, 0.016, 'x', [0.38, 0.84, 0.38]), box('trim', [0.05, 0.1, 0.13], [0.385, 0.84, 0.38], 0.02),
        box('trim', [0.02, 0.03, 0.34], [0.38, 0.84, 0.38]), box('trim', [0.02, 0.17, 0.03], [0.38, 0.75, 0.38]))],
};

/** One side of a mirrored panel, for parts that explode left and right. */
function oneSide({ geometry, look }, s) {
    const half = geometry.clone();
    const count = geometry.index.count / 2;
    half.setIndex(Array.from(geometry.index.array).slice(s === 1 ? 0 : count, s === 1 ? count : undefined));
    return { geometry: half, look };
}

