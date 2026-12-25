// More of the running gear: what holds the brakes, springs, steering and gearbox together, and the gears
// inside the gearbox and differential. Drawn where they end up: layout.js doesn't move these.

import { AXLE, WHEEL_RADIUS } from './body';
import { belt, bolts, box, cyl, pipe, piece, sheet, turned } from './shapes';

const SIDES = [1, -1];
const CORNERS = Object.values(AXLE).flatMap((x) => SIDES.map((s) => [x, s]));
const both = (build) => () => SIDES.map(build);
const one = (explode, ...shapes) => [piece(explode, ...shapes)];
const circle = (count, r, build, turn = 0) => Array.from({ length: count }, (_, i) => {
    const a = (i / count) * Math.PI * 2 + turn;
    return build(Math.cos(a) * r, Math.sin(a) * r, a);
});

/** The calipers sit behind the front axle and ahead of the rear one: `back` is which way, `size` how big. */
const BRAKES = { [AXLE.front]: { back: -1, size: 1 }, [AXLE.rear]: { back: 1, size: 0.9 } };

/** A flat wheel with a hole in it whose edge follows `radius(u)`, u from 0 to 1 round it. `taper` shrinks one face. */
const plate = (look, radius, columns, hole, width, axis, [x, y, z], { turn = 0, taper = 1 } = {}) => {
    // Edges are listed twice so that each face is shaded flat.
    const section = [[0, -1, 1], [1, -1, 1], [1, -1, 1], [1, 1, taper], [1, 1, taper], [0, 1, 1], [0, 1, 1], [0, -1, 1]];
    return sheet(look, (u, v) => {
        const [rim, end, scale] = section[Math.round(v * 7)];
        const r = rim ? radius(u) * scale : hole;
        const a = u * Math.PI * 2 + turn;
        const d = (end * width) / 2;
        const [c, h] = [Math.cos(a) * r, Math.sin(a) * r];
        return { x: [x + d, y + h, z + c], y: [x + c, y + d, z + h], z: [x + c, y + h, z + d] }[axis];
    }, columns, 7);
};
/** A gear, with pointed teeth, or square ones when `square` is set. */
const gear = (look, teeth, r, depth, hole, width, axis, at, { square = false, ...rest } = {}) => {
    const steps = square ? 4 : 2;
    return plate(look, (u) => (Math.round(u * teeth * steps) % steps < steps / 2 ? r : r - depth), teeth * steps, hole, width, axis, at, rest);
};

/** A bolt right through something: head and washer at one end, nut at the other. */
const throughBolt = ([x, y, z], length, r = 0.0065) => [
    cyl('steel', r, length, 'x', [x, y, z], r, 8),
    [1, -1].map((end) => cyl('steel', r * 1.8, 0.009, 'x', [x + end * (length * 0.4 + 0.006), y, z], r * 1.8, 6)), cyl('steel', r * 2.3, 0.003, 'x', [x + length * 0.4, y, z], r * 2.3, 10),
];

/** Where each spring and damper stands, and the height of its upper spring seat. */
const DAMPERS = [[AXLE.front, 0.58, 0.78, 0.4], [AXLE.rear - 0.08, 0.56, 0.74, 0.4]];
const eachDamper = (build) => () => DAMPERS.flatMap(([x, z, top, low]) => SIDES.map((s) => build(x, z * s, top, low, s)));

export const runningParts = {
    // ---------------------------------------------------------------------------------- Brakes
    'caliper-carriers': () => CORNERS.map(([axle, s]) => {
        const { back, size } = BRAKES[axle];
        const [high, low] = size === 1 ? [[0.135, 0.134], [0.158, -0.074]] : [[0.125, 0.117], [0.155, -0.057]];
        const inner = 0.081;
        return piece([0.3 * back, 0.02, 0.4 * s],
            box('iron', [0.022, high[1] - low[1] + 0.022, 0.014], [axle + back * inner, WHEEL_RADIUS + (high[1] + low[1]) / 2, 0.659 * s]),
            [high, low].map(([d, h]) => [
                box('iron', [d - inner + 0.022, 0.022, 0.014], [axle + back * (d + inner) / 2, WHEEL_RADIUS + h, 0.659 * s]),
                box('iron', [0.022, 0.022, 0.126], [axle + back * d, WHEEL_RADIUS + h, 0.724 * s]),
                box('iron', [0.05, 0.022, 0.012], [axle + back * (d - 0.018), WHEEL_RADIUS + h, 0.781 * s]),
            ]),
            [high[1] - 0.045, low[1] + 0.045].map((h) => [cyl('iron', 0.016, 0.02, 'z', [axle + back * inner, WHEEL_RADIUS + h, 0.657 * s], 0.016, 14), bolts([[axle + back * inner, WHEEL_RADIUS + h, 0.642 * s]], 'z', 0.011)]));
    }),
    'caliper-pistons': () => CORNERS.map(([axle, s]) => {
        const { back, size } = BRAKES[axle];
        const at = [axle + back * 0.135, WHEEL_RADIUS + 0.03, 0.657 * s];
        const along = (profile) => profile.map(([r, d]) => [r * size, d * s]);
        return piece([0.32 * back, 0.12, 0.62 * s],
            turned('steel', along([[0, 0], [0.025, 0], [0.027, 0.003], [0.027, 0.045], [0.021, 0.045], [0.021, 0.012], [0, 0.012]]), 'z', at, 24),
            turned('rubber', along([[0.027, 0.03], [0.032, 0.032], [0.0285, 0.035], [0.032, 0.038], [0.0285, 0.041], [0.027, 0.041]]), 'z', at, 24),
            cyl('rubber', 0.0282 * size, 0.004, 'z', [at[0], at[1], at[2] + 0.014 * s]));
    }),
    'pad-springs': () => CORNERS.map(([axle, s]) => {
        const { back, size } = BRAKES[axle];
        const [x, y] = [axle + back * 0.084, WHEEL_RADIUS + 0.03];
        const reach = 0.075 * size;
        const wire = [[0.028, 0.35, 0.002], [0.045, 0.8, 0.004], [0.052, 1.12, 0.006], [0.068, 1.12, 0.006], [0.074, 0.7, 0.004], [0.074, 0, 0.004]];
        return piece([0.15 * back, 0.1, 0.92 * s],
            // A bent clip at each end of each pad, and the wire spring across the outside of the caliper.
            [0.757, 0.713].flatMap((z) => [1, -1].flatMap((end) => [box('alloy', [0.03, 0.0015, 0.018], [x, y + end * reach, z * s]), box('alloy', [0.0015, 0.014, 0.018], [x - back * 0.015, y + end * (reach + 0.006), z * s])])),
            pipe('steel', 0.0024, [...wire, ...wire.slice(0, -1).reverse().map(([a, b, c]) => [a, -b, c])].map(([a, b, c]) => [axle + back * (0.06 + a), y + b * reach, (0.786 + c) * s]), 5));
    }),

    // One motor in the middle (`epb-actuator` in mechanics.js) pulls a cable to each rear caliper.
    'parking-brake-cables': () => SIDES.map((s) => piece([0.1, 0.12, 0.3 * s],
        pipe('rubber', 0.006, [[-1.27, 0.505, 0.075 * s], [-1.265, 0.505, 0.2 * s], [-1.24, 0.47, 0.4 * s], [-1.21, 0.42, 0.56 * s], [-1.235, 0.375, 0.63 * s]], 8),
        pipe('steel', 0.002, [[-1.235, 0.375, 0.63 * s], [-1.26, 0.35, 0.645 * s]], 5), cyl('steel', 0.009, 0.02, 'z', [-1.27, 0.505, 0.085 * s], 0.009, 10),
        box('steel', [0.03, 0.004, 0.02], [-1.24, 0.462, 0.4 * s]), box('iron', [0.014, 0.05, 0.012], [-1.262, 0.345, 0.65 * s]))),

    // ---------------------------------------------------------------------------------- Suspension
    'bump-stops': eachDamper((x, z, top, _, s) => piece([0.22, 0.5, 0.3 * s],
        turned('fuel', [[0.029, 0], [0.036, 0.003], [0.037, 0.014], [0.033, 0.02], [0.041, 0.028], [0.041, 0.038], [0.035, 0.044], [0.043, 0.052], [0.043, 0.066], [0.029, 0.066]], 'y', [x, top - 0.073, z], 20))),
    'damper-boots': eachDamper((x, z, top, _, s) => piece([-0.22, 0.45, 0.3 * s],
        turned('rubber', [[0.03, 0], ...Array.from({ length: 13 }, (_, i) => [i % 2 ? 0.0335 : 0.041, 0.004 + i * 0.011]), [0.03, 0.142]], 'y', [x, top - 0.217, z], 20))),
    'spring-seats': eachDamper((x, z, top, low, s) => piece([0, 0.45, 0.52 * s],
        [[top - 0.006, -1], [low + 0.006, 1]].map(([y, way]) => turned('rubber', [[0.048, 0], [0.08, 0], [0.081, 0.018], [0.074, 0.018], [0.073, 0.005], [0.048, 0.005]].map(([r, d]) => [r, d * way]), 'y', [x, y, z], 28)))),
    'rear-top-mounts': both((s) => piece([0, 0.66, 0.3 * s],
        turned('rubber', [[0.013, 0], [0.04, 0], [0.047, 0.006], [0.043, 0.014], [0.047, 0.022], [0.013, 0.026]], 'y', [-1.49, 0.751, 0.56 * s], 24),
        plate('alloy', (u) => 0.074 - 0.008 * Math.cos(u * Math.PI * 8), 32, 0.014, 0.01, 'y', [-1.49, 0.782, 0.56 * s]),
        // Four nuts round the damper rod, reached from inside the boot.
        SIDES.flatMap((a) => SIDES.map((b) => [cyl('steel', 0.005, 0.04, 'y', [-1.49 + 0.047 * a, 0.798, (0.56 + 0.047 * b) * s], 0.005, 8), bolts([[-1.49 + 0.047 * a, 0.793, (0.56 + 0.047 * b) * s]], 'y', 0.009)])),
        bolts([[-1.49, 0.8, 0.56 * s]], 'y', 0.018))),
    'rear-knuckles': both((s) => piece([0, -0.05, 0.24 * s],
        turned('alloy', [[0.046, 0], [0.062, 0], [0.064, 0.008], [0.06, 0.03], [0.046, 0.03], [0.046, 0]].map(([r, d]) => [r, d * s]), 'z', [AXLE.rear, WHEEL_RADIUS, 0.611 * s], 28),
        // Up to the top arm, down to the lower arms, and back to the toe link.
        pipe('alloy', 0.018, [[-1.42, 0.392, 0.63 * s], [-1.435, 0.45, 0.636 * s], [-1.41, 0.52, 0.65 * s]]), pipe('alloy', 0.018, [[-1.45, 0.295, 0.63 * s], [-1.475, 0.265, 0.64 * s], [-1.48, 0.238, 0.655 * s]]),
        pipe('alloy', 0.015, [[-1.365, 0.3, 0.63 * s], [-1.33, 0.27, 0.645 * s], [-1.3, 0.25, 0.655 * s]]), pipe('alloy', 0.013, [[-1.465, 0.325, 0.63 * s], [-1.53, 0.302, 0.64 * s], [-1.6, 0.29, 0.655 * s]]),
        [[-1.41, 0.522, 0.65], [-1.48, 0.238, 0.655], [-1.3, 0.25, 0.655], [-1.6, 0.29, 0.655]].map(([x, y, z]) => [cyl('alloy', 0.023, 0.03, 'x', [x, y, z * s], 0.023, 16), cyl('rubber', 0.016, 0.034, 'x', [x, y, z * s], 0.016, 14), cyl('steel', 0.008, 0.044, 'x', [x, y, z * s], 0.008, 8)]))),
    'hub-nuts': both((s) => piece([0, 0, 0.56 * s],
        cyl('steel', 0.028, 0.004, 'z', [AXLE.rear, WHEEL_RADIUS, 0.7775 * s]), cyl('steel', 0.0225, 0.02, 'z', [AXLE.rear, WHEEL_RADIUS, 0.789 * s], 0.0225, 6),
        cyl('dark', 0.0165, 0.007, 'z', [AXLE.rear, WHEEL_RADIUS, 0.802 * s], 0.0165, 20), cyl('steel', 0.0125, 0.03, 'z', [AXLE.rear, WHEEL_RADIUS, 0.796 * s], 0.0125, 16))),
    'anti-roll-bar-bushes': () => [[1.8, 0.3, 0.02, 0.0265, 0.13], [-1.68, 0.4, 0.0175, 0.073, -0.13]].map(([x, y, half, stand, out]) => piece([out, -0.42, 0], SIDES.map((s) => {
        const z = 0.28 * s;
        const foot = half + 0.014;
        return [
            cyl('rubber', half - 0.002, half * 2 + 0.012, 'z', [x, y, z], half - 0.002, 16),
            box('steel', [half * 2 + 0.006, 0.003, 0.026], [x, y + half + 0.0015, z]), [1, -1].map((e) => [box('steel', [0.003, half * 2, 0.026], [x + e * (half + 0.0015), y, z]), box('steel', [0.026, 0.003, 0.026], [x + e * foot, y - half + 0.0015, z])]),
            box('dark', [half * 2 + 0.054, stand, 0.03], [x + (out > 0 ? -0.008 : 0.006), y - half - stand / 2, z]), bolts([1, -1].map((e) => [x + e * (foot + 0.002), y - half + 0.007, z]), 'y', 0.007),
        ];
    }))),
    'subframe-bolts': () => one([0, -0.62, 0], [[1.72, 0.19, 0.36], [1.36, 0.185, 0.32], [-1.2, 0.235, 0.35], [-1.66, 0.235, 0.35]].flatMap(([x, y, z]) => SIDES.map((s) => [
        cyl('steel', 0.027, 0.004, 'y', [x, y - 0.002, z * s], 0.027, 18), cyl('steel', 0.014, 0.013, 'y', [x, y - 0.01, z * s], 0.014, 6),
        cyl('steel', 0.0075, 0.17, 'y', [x, y + 0.083, z * s], 0.0075, 8), cyl('dark', 0.0088, 0.03, 'y', [x, y + 0.15, z * s], 0.0088, 8),
    ]))),
    'arm-bolts': () => [[0.28, [[1.4, 0.24, 0.34], [1.38, 0.62, 0.52], [1.62, 0.62, 0.52]]], [-0.28, [[-1.48, 0.235, 0.33], [-1.26, 0.255, 0.32], [-1.36, 0.53, 0.4], [-1.66, 0.28, 0.34]]]]
        .flatMap(([out, points]) => SIDES.map((s) => piece([out, -0.22, 0.2 * s], points.map(([x, y, z]) => throughBolt([x, y, z * s], 0.086)),
            // The upright bolt through the big bush of the banana arm.
            out > 0 ? [cyl('steel', 0.007, 0.082, 'y', [1.73, 0.228, 0.435 * s], 0.007, 8), bolts([[1.73, 0.265, 0.435 * s], [1.73, 0.191, 0.435 * s]], 'y', 0.012)] : []))),
    'wheel-weights': () => CORNERS.map(([axle, s]) => piece([0, 0, 0.66 * s], Array.from({ length: 5 }, (_, i) => {
        const a = (axle > 0 ? -1.0 : -2.2) + i * 0.095;
        const weight = box('steel', [0.018, 0.004, 0.02], [0, 0, 0]);
        weight.geometry.rotateZ(a + Math.PI / 2).translate(axle + Math.cos(a) * 0.2125, WHEEL_RADIUS + Math.sin(a) * 0.2125, 0.75 * s);
        return weight;
    }))),
    'height-sensors': () => [[1.5, 0.255, -0.345, 1.452, 0.25, 0.25], [-1.31, 0.3, -0.335, -1.275, 0.262, -0.25]].map(([x, y, z, tip, arm, out]) => piece([out, 0.12, -0.4],
        box('steel', [0.05, 0.003, 0.04], [x, y + 0.0015, z]), box('steel', [0.05, 0.06, 0.003], [x, y + 0.03, z - 0.018]),
        box('plastic', [0.05, 0.036, 0.018], [x, y + 0.042, z - 0.028]), cyl('plastic', 0.018, 0.01, 'z', [x, y + 0.042, z - 0.041], 0.018, 16), box('dark', [0.022, 0.02, 0.016], [x + 0.034, y + 0.042, z - 0.028]),
        pipe('steel', 0.0045, [[x, y + 0.042, z - 0.05], [(x + tip) / 2, y + 0.044, z - 0.085], [tip, y + 0.046, z - 0.115]], 6),
        cyl('plastic', 0.0035, y + 0.04 - arm, 'y', [tip, (y + 0.046 + arm) / 2, z - 0.12], 0.0035, 8), [y + 0.046, arm + 0.006].map((h) => cyl('rubber', 0.0085, 0.014, 'z', [tip, h, z - 0.12], 0.0085, 12)))),

    // ---------------------------------------------------------------------------------- Steering
    'rack-mounts': () => one([0.25, -0.3, 0], SIDES.map((s) => [
        box('alloy', [0.034, 0.022, 0.034], [1.706, 0.279, 0.1 * s]), cyl('alloy', 0.021, 0.034, 'y', [1.728, 0.275, 0.1 * s], 0.021, 20), cyl('rubber', 0.0155, 0.044, 'y', [1.728, 0.274, 0.1 * s], 0.0155, 16),
        cyl('steel', 0.013, 0.003, 'y', [1.728, 0.2975, 0.1 * s], 0.013, 14), bolts([[1.728, 0.304, 0.1 * s]], 'y', 0.0095), cyl('steel', 0.006, 0.12, 'y', [1.728, 0.24, 0.1 * s], 0.006, 8),
    ])),
    'steering-rack-pipes': () => one([0.32, -0.12, 0],
        pipe('steel', 0.0045, [[1.709, 0.345, 0.2], [1.722, 0.342, 0.185], [1.722, 0.337, 0.12], [1.722, 0.336, -0.1], [1.718, 0.335, -0.2], [1.695, 0.33, -0.226]], 6),
        pipe('steel', 0.0045, [[1.651, 0.348, 0.206], [1.64, 0.346, 0.215], [1.642, 0.34, 0.232], [1.668, 0.329, 0.236]], 6),
        [[1.712, 0.345, 0.2], [1.648, 0.348, 0.206]].map((p) => cyl('steel', 0.008, 0.012, 'x', p, 0.008, 6)), [[1.69, 0.328, -0.226], [1.673, 0.328, 0.236]].map((p) => cyl('steel', 0.008, 0.012, 'y', p, 0.008, 6))),
    'pas-hoses': () => one([0.42, -0.05, 0.05],
        // High pressure from the pump across the front of the engine to the rack, then the return to the reservoir.
        pipe('rubber', 0.0085, [[1.895, 0.588, -0.17], [1.92, 0.53, -0.16], [1.915, 0.33, -0.1], [1.88, 0.29, 0.08], [1.8, 0.34, 0.22], [1.722, 0.368, 0.225]]), pipe('steel', 0.005, [[1.722, 0.368, 0.225], [1.712, 0.362, 0.217], [1.702, 0.36, 0.212]], 6),
        cyl('steel', 0.011, 0.026, 'y', [1.895, 0.588, -0.17], 0.011, 12), cyl('steel', 0.009, 0.012, 'x', [1.71, 0.361, 0.215], 0.009, 6),
        pipe('rubber', 0.0075, [[1.705, 0.322, 0.212], [1.76, 0.275, 0.215], [1.9, 0.25, 0.18], [1.945, 0.24, 0], [1.93, 0.25, -0.24], [1.89, 0.4, -0.345], [1.86, 0.56, -0.375], [1.838, 0.7, -0.383]]),
        cyl('steel', 0.0095, 0.006, 'y', [1.841, 0.68, -0.382], 0.0095, 12)),

    // ---------------------------------------------------------------------------------- Gearbox and differential
    'gearbox-clutches': () => {
        const Y = 0.41;
        // Clutch packs (thin plates) and planetary gear sets, one behind the other on the same shaft.
        const pack = (x) => [0.009, 0, -0.009].map((o, i) => cyl(i % 2 ? 'steel' : 'copper', i % 2 ? 0.088 : 0.084, 0.0055, 'x', [x + o, Y, 0], i % 2 ? 0.088 : 0.084, 22));
        const set = (x, end) => [
            turned('steel', [[0.072, -0.01], [0.087, -0.01], [0.087, 0.01], [0.072, 0.01], [0.072, -0.01]], 'x', [x, Y, 0], 28),
            end ? gear('steel', 12, 0.025, 0.005, 0.01, 0.026, 'x', [x, Y, 0]) : cyl('steel', 0.023, 0.026, 'x', [x, Y, 0], 0.023, 14),
            circle(3, 0.048, (a, b) => (end ? gear('copper', 10, 0.0255, 0.005, 0.007, 0.024, 'x', [x, Y + a, b]) : cyl('copper', 0.023, 0.024, 'x', [x, Y + a, b], 0.023, 12))),
        ];
        return one([-0.18, 0.4, 0], cyl('steel', 0.013, 0.42, 'x', [0.9, Y, 0], 0.013, 14), [1.02, 0.985, 0.905, 0.825, 0.79].map(pack), [1.06, 0.945, 0.865, 0.745].map((x, i) => set(x, i % 3 === 0)));
    },
    'gearbox-oil-pump': () => one([-0.12, 0.3, -0.4],
        cyl('alloy', 0.042, 0.03, 'x', [1.105, 0.36, -0.07], 0.042, 28), box('alloy', [0.026, 0.03, 0.05], [1.104, 0.336, -0.05]), bolts(circle(5, 0.033, (a, b) => [1.121, 0.36 + a, -0.07 + b]), 'x', 0.005),
        gear('steel', 18, 0.036, 0.005, 0.018, 0.009, 'x', [1.135, 0.42, 0]), gear('steel', 12, 0.025, 0.005, 0.004, 0.009, 'x', [1.135, 0.36, -0.07]), cyl('steel', 0.007, 0.03, 'x', [1.128, 0.36, -0.07], 0.007, 10),
        belt([[0, 0.42, 0.036], [-0.07, 0.36, 0.025]], 1.13, 0.01, 0.004), pipe('alloy', 0.011, [[1.1, 0.33, -0.07], [1.098, 0.31, -0.066], [1.085, 0.296, -0.055]])),
    'gear-park-lock': () => one([-0.3, 0.25, 0.32],
        gear('steel', 9, 0.06, 0.014, 0.022, 0.02, 'x', [0.665, 0.405, 0], { square: true, turn: -Math.PI / 2 - (2 * Math.PI * 0.625) / 9 }),
        // The pawl swings up into a gap in the wheel. The rod pushes it there and the spring pulls it out.
        box('dark', [0.016, 0.012, 0.115], [0.665, 0.334, 0.012]), box('dark', [0.016, 0.018, 0.013], [0.665, 0.347, 0]), cyl('steel', 0.006, 0.034, 'x', [0.665, 0.334, 0.066], 0.006, 10), cyl('dark', 0.011, 0.018, 'x', [0.665, 0.334, 0.066], 0.011, 14),
        cyl('copper', 0.005, 0.022, 'x', [0.678, 0.322, -0.036], 0.009, 14), cyl('steel', 0.0035, 0.06, 'x', [0.715, 0.322, -0.036], 0.0035, 8)),
    'gearbox-output-flange': () => one([-0.36, -0.12, 0],
        plate('steel', (u) => 0.037 + 0.016 * Math.cos(u * Math.PI * 6), 36, 0.012, 0.01, 'x', [0.4655, 0.4, 0]), cyl('steel', 0.019, 0.21, 'x', [0.575, 0.402, 0], 0.019, 18),
        gear('steel', 16, 0.022, 0.004, 0.01, 0.045, 'x', [0.61, 0.402, 0]), cyl('rubber', 0.03, 0.008, 'x', [0.476, 0.4, 0], 0.03, 20)),
    'diff-gears': () => one([0, 0.34, 0],
        // The large crown wheel, the pinion that drives it, and the cage with the small gears that split the drive.
        gear('steel', 36, 0.086, 0.005, 0.04, 0.02, 'z', [-1.41, 0.345, -0.044], { taper: 0.93 }), bolts(circle(8, 0.052, (a, b) => [-1.41 + a, 0.345 + b, -0.057]), 'z', 0.0055),
        gear('copper', 12, 0.028, 0.007, 0.01, 0.034, 'x', [-1.352, 0.342, -0.004], { taper: 1.25 }), cyl('steel', 0.014, 0.15, 'x', [-1.262, 0.345, -0.002], 0.014, 14),
        turned('iron', [[0.018, -0.03], [0.043, -0.03], [0.043, -0.012], [0.03, 0.0], [0.03, 0.036], [0.018, 0.036], [0.018, -0.03]], 'z', [-1.41, 0.345, 0], 20), cyl('steel', 0.007, 0.074, 'y', [-1.41, 0.345, 0.012], 0.007, 10)),
    'diff-plugs': () => one([-0.3, -0.12, 0], cyl('copper', 0.0195, 0.003, 'x', [-1.5415, 0.345, 0], 0.0195, 20), cyl('steel', 0.0175, 0.008, 'x', [-1.547, 0.345, 0], 0.0175, 20), cyl('dark', 0.008, 0.001, 'x', [-1.5515, 0.345, 0], 0.008, 6), cyl('steel', 0.012, 0.018, 'x', [-1.531, 0.345, 0], 0.012, 14)),
    'diff-breather': () => one([0.05, 0.2, 0.15], cyl('steel', 0.006, 0.03, 'y', [-1.41, 0.461, 0.02], 0.006, 10), bolts([[-1.41, 0.457, 0.02]], 'y', 0.009), turned('plastic', [[0.006, 0], [0.012, 0], [0.013, 0.004], [0.013, 0.012], [0.009, 0.016], [0, 0.017]], 'y', [-1.41, 0.47, 0.02], 18)),

    // A bar across the car in front of the rear subframe, under the exhaust.
    'subframe-brace': () => one([0, -0.5, 0], box('iron', [0.032, 0.014, 0.72], [-1.12, 0.205, 0], 0.004), [-0.24, -0.08, 0.08, 0.24].map((z) => box('trim', [0.012, 0.0155, 0.032], [-1.12, 0.205, z])),
        SIDES.map((s) => [cyl('iron', 0.03, 0.012, 'y', [-1.13, 0.216, 0.36 * s], 0.03, 20), bolts([[-1.13, 0.205, 0.36 * s]], 'y', 0.012)])),
};
