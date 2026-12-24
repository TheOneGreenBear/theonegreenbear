// The body and cabin. The outside is two curved skins, the lower body and the glasshouse, cut into
// panels: each panel is a rectangle on the skin, so neighbours always line up. Overall size follows the
// published figures (4.96 m long, 2.91 m wheelbase, 1.46 m high); the curves between are by eye.

import { ball, box, cyl, pipe, piece, ring, sheet } from './shapes';

export const AXLE = { front: 1.5, rear: -1.41 };
export const WHEEL_RADIUS = 0.339;

const MIDDLE = -0.05;
const HALF_LENGTH = 2.48;
const HALF_WIDTH = 0.935;
const SILL = 0.2;
const ARCH = 0.4;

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

const shoulder = curve([[-2.53, 0.84], [-2.3, 0.95], [-1.6, 0.985], [-0.5, 0.955], [0.9, 0.925], [1.6, 0.865], [2.1, 0.755], [2.43, 0.6]]);
const deck = curve([[-2.53, 0.93], [-2.4, 1.05], [-1.9, 1.09], [-0.5, 1.03], [1, 1.02], [1.5, 0.965], [2.05, 0.845], [2.3, 0.725], [2.43, 0.62]]);
const roofline = curve([[-1.98, 1.09], [-1.7, 1.19], [-1.3, 1.335], [-0.9, 1.43], [-0.45, 1.46], [-0.1, 1.435], [0.25, 1.335], [0.65, 1.175], [1.02, 1.02]]);

/** Half the width of the car at x: nearly straight sides, rounded off at the nose and tail. */
const halfWidth = (x) => HALF_WIDTH * Math.max(0, 1 - Math.abs((x - MIDDLE) / HALF_LENGTH) ** 9) ** 0.36;

const bottom = (x) => Math.max(SILL, ...Object.values(AXLE).map((axle) =>
    Math.abs(x - axle) < ARCH ? WHEEL_RADIUS + Math.sqrt(ARCH ** 2 - (x - axle) ** 2) : 0));

/** Columns bunch up towards the ends of the car, where the body curves in. */
const along = (from, to) => {
    const angle = (x) => Math.asin(Math.max(-1, Math.min(1, (x - MIDDLE) / HALF_LENGTH)));
    const [a, b] = [angle(from), angle(to)];
    return (u) => MIDDLE + HALF_LENGTH * Math.sin(a + (b - a) * u);
};

const sidePoint = (x, s, out = 0) => {
    const y = Math.max(bottom(x), SILL + s * (shoulder(x) - SILL));
    const h = (y - SILL) / (shoulder(x) - SILL);
    const tuck = h < 0.45 ? 0.07 * ((0.45 - h) / 0.45) ** 2 : 0.07 * ((h - 0.45) / 0.55) ** 2;
    return [x, y, halfWidth(x) * (1 - tuck) + out];
};

/** q runs from 0 at the shoulder to 1 in the middle of the car. */
const topPoint = (x, q, out = 0) => {
    const edge = halfWidth(x) * 0.93;
    const z = edge * (1 - q);
    const crown = edge > 0 ? 1 - (z / edge) ** 2.4 : 1;
    return [x, shoulder(x) + (deck(x) - shoulder(x)) * crown + out, z];
};

/** The glasshouse: f runs from 0 at the windows' bottom edge to 1 in the middle of the roof. */
const housePoint = (x, f) => {
    const base = shoulder(x) + 0.01;
    const height = Math.max(0.01, roofline(x) - base);
    const angle = (f * Math.PI) / 2;
    const y = Math.sin(angle) ** 0.8;
    return [x, base + height * y, halfWidth(x) * 0.9 * Math.cos(angle) ** 0.62 * (1 - 0.42 * height * y)];
};

const side = (look, from, to, s0, s1, out = 0) => {
    const x = along(from, to);
    return sheet(look, (u, v) => sidePoint(x(u), s0 + (s1 - s0) * v, out), Math.ceil(Math.abs(to - from) * 36) + 6, 12, true);
};
const top = (look, from, to, q0, q1, out = 0) => {
    const x = along(from, to);
    return sheet(look, (u, v) => topPoint(x(u), q0 + (q1 - q0) * v, out), Math.ceil(Math.abs(to - from) * 24) + 6, 10, true);
};
const house = (look, from, to, f0, f1) =>
    sheet(look, (u, v) => housePoint(from + (to - from) * u, f0 + (f1 - f0) * v), Math.ceil(Math.abs(to - from) * 24) + 4, 10, true);

/** How far forward (or back, with end = -1) the bumper reaches at a distance z off centre. */
const noseX = (z, end = 1) => MIDDLE + end * HALF_LENGTH * (1 - (Math.abs(z) / HALF_WIDTH) ** (1 / 0.36)) ** (1 / 9);

/** Points on the skin, for fitting smaller parts to it. */
export const skin = { side: sidePoint, top: topPoint, house: housePoint, noseX };

/** A panel on the very front (or back) of the car, found from its height and distance off centre. */
const nose = (look, width, y0, y1, out, end = 1) => sheet(look, (u, v) => {
    const z = (u - 0.5) * width;
    const y = y0 + (y1 - y0) * v;
    return [noseX(z, end) + end * out, y, z];
}, 24, 6);

/** The plastic lining inside a pair of wheel arches: the curved roof and the inner wall. */
const archLiner = (axle) => {
    const point = (u, r, z) => [axle + Math.cos(Math.PI * u) * r, WHEEL_RADIUS + Math.sin(Math.PI * u) * r, z];
    return [
        sheet('trim', (u, v) => point(u, ARCH, 0.67 + v * 0.21), 24, 2, true),
        sheet('trim', (u, v) => point(u, 0.24 + v * (ARCH - 0.24), 0.67), 24, 2, true),
    ];
};

const seat = (x, z, width) => [
    box('leather', [0.5, 0.14, width], [x, 0.47, z], 0.05),
    box('leather', [0.14, 0.56, width], [x - 0.28, 0.78, z], 0.05),
    box('leather', [0.09, 0.16, width * 0.5], [x - 0.33, 1.13, z], 0.03),
];

const grilleBars = (width, y0, y1, rows, columns) => [
    ...Array.from({ length: rows }, (_, i) => box('steel', [0.012, 0.005, width], [2.445, y0 + ((i + 1) * (y1 - y0)) / (rows + 1), 0])),
    ...Array.from({ length: columns }, (_, i) => box('steel', [0.012, y1 - y0, 0.005], [2.445, (y0 + y1) / 2, -width / 2 + ((i + 1) * width) / (columns + 1)])),
];

export const bodyParts = {
    bonnet: () => [piece([0.1, 0.95, 0], top('paint', 1.0, 2.27, 0.1, 1))],

    'front-bumper': () => [piece([0.75, 0, 0],
        side('paint', 1.905, 2.43, 0, 0.68),
        side('paint', 2.33, 2.43, 0.68, 1),
        top('paint', 2.28, 2.43, 0, 1),
        nose('trim', 0.62, 0.41, 0.6, 0.008),
        nose('trim', 0.9, 0.23, 0.33, 0.006),
        grilleBars(0.58, 0.42, 0.59, 7, 11),
    )],

    'front-wings': () => [piece([0.1, 0.35, 0],
        side('paint', 0.97, 1.895, 0, 1), side('paint', 1.905, 1.97, 0.69, 1), top('paint', 0.97, 2.27, 0, 0.095),
        archLiner(AXLE.front))],

    doors: () => [1, -1].map((s) => {
        const keep = (panel) => oneSide(panel, s);
        return piece([0, 0.1, 0.8 * s],
            keep(side('paint', -0.115, 0.96, 0.09, 1)),
            keep(side('paint', -1.0, -0.125, 0.09, 1)),
            box('trim', [0.9, 0.5, 0.03], [0.42, 0.62, 0.85 * s], 0.012), box('trim', [0.75, 0.45, 0.03], [-0.52, 0.66, 0.85 * s], 0.012));
    }),
    mirrors: () => [1, -1].map((s) => piece([0.1, 0.15, 1.0 * s],
        ball('paint', 0.1, [0.62, 1.0, 1.0 * s], [0.75, 0.72, 1.05]), box('trim', [0.05, 0.03, 0.12], [0.63, 0.96, 0.91 * s]), box('glass', [0.006, 0.1, 0.15], [0.553, 1.0, 1.0 * s], 0.002))),
    'door-handles': () => [1, -1].map((s) => piece([0, 0.1, 0.95 * s],
        [[0, 0.8], [-0.88, 0.81]].map(([x, y]) => box('steel', [0.2, 0.022, 0.02], [x, y, 0.945 * s], 0.008)))),

    'rear-wings': () => [piece([-0.15, 0.35, 0],
        side('paint', -2.0, -1.01, 0, 1), side('paint', -2.485, -2.01, 0.63, 1), top('paint', -2.42, -1.0, 0, 0.1),
        archLiner(AXLE.rear))],

    'rear-bumper': () => [piece([-0.75, 0, 0],
        side('paint', -2.53, -2.01, 0, 0.62), nose('trim', 1.1, 0.23, 0.34, 0.006, -1))],

    'boot-lid': () => [piece([-0.35, 0.75, 0],
        top('paint', -2.42, -1.93, 0.105, 1), top('paint', -2.53, -2.425, 0, 1), side('paint', -2.53, -2.485, 0.63, 1),
        nose('steel', 0.62, 0.79, 0.815, 0.012, -1))],

    roof: () => [piece([0, 0.75, 0],
        house('paint', -0.98, 0.24, 0.64, 1), house('paint', -1.97, 1.0, 0.54, 0.635),
        house('paint', -1.97, -1.5, 0, 0.54), house('trim', -0.17, -0.07, 0, 0.54))],

    glass: () => [piece([0, 1.05, 0],
        house('glass', 0.25, 1.01, 0.645, 1), house('glass', -1.97, -0.99, 0.645, 1),
        house('glass', -0.06, 0.82, 0.02, 0.53), house('glass', -1.49, -0.18, 0.02, 0.53))],

    headlights: () => [piece([0.6, 0.25, 0],
        side('trim', 1.975, 2.33, 0.69, 1, -0.045),
        side('glass', 1.98, 2.325, 0.7, 0.98, 0.003),
        [1, -1].flatMap((s) => [
            cyl('lamp', 0.055, 0.05, 'x', [2.17, 0.63, 0.68 * s]),
            cyl('lamp', 0.045, 0.05, 'x', [2.25, 0.61, 0.56 * s]),
            pipe('lamp', 0.008, [[2.06, 0.67, 0.8 * s], [2.16, 0.56, 0.77 * s], [2.3, 0.55, 0.6 * s]]),
        ]))],

    'tail-lights': () => [piece([-0.6, 0.2, 0], side('lampRed', -2.48, -2.14, 0.66, 0.93, 0.004))],

    chassis: () => [piece([0, -0.12, 0],
        box('dark', [1.95, 0.02, 0.62], [-0.05, 0.215, 0.5]), box('dark', [1.95, 0.02, 0.62], [-0.05, 0.215, -0.5]),
        box('dark', [1.95, 0.02, 0.36], [-0.05, 0.47, 0]),
        box('dark', [1.95, 0.25, 0.02], [-0.05, 0.345, 0.18]), box('dark', [1.95, 0.25, 0.02], [-0.05, 0.345, -0.18]),
        box('dark', [0.85, 0.02, 1.0], [-1.98, 0.3, 0]), box('dark', [0.02, 0.62, 1.5], [0.93, 0.62, 0]),
        [1, -1].flatMap((s) => [
            oneSide(side('dark', -1.0, 1.09, 0, 0.08), s),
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

