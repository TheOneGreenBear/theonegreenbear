// The small parts on and around the engine: bearings, seals, bolts, clips and what's inside the turbo.
// layout.js doesn't move these, so positions here are final.

import { bolts, box, cyl, pipe, piece, ring, sheet, turned } from './shapes';

const SIDES = [1, -1];
const CYLINDERS = [1.82, 1.7, 1.58, 1.46]; // x of each cylinder from the front. Number 1 is the last, by the gearbox.
const CRANK = 0.42; // Height of the crankshaft.
const CAM = { y: 0.79, z: 0.06 };
const TURBO = { y: 0.66, z: 0.26 };
const one = (explode, ...shapes) => [piece(explode, ...shapes)];
const circle = (count, build, turn = 0) => Array.from({ length: count }, (_, i) => build((i / count) * Math.PI * 2 + turn, i));

// The outer cylinders' crank pins and pistons are up while the inner two are down.
const crankPin = (i) => CRANK + (i === 0 || i === 3 ? 0.045 : -0.045);
const pistonTop = (i) => 0.575 + (i === 0 || i === 3 ? 0.045 : -0.045);

/** Every valve: [x, side]. There are four to a cylinder. */
const VALVES = CYLINDERS.flatMap((x) => SIDES.flatMap((s) => [-0.02, 0.02].map((o) => [x + o, s])));

// Each of these stands a flat outline at a point, facing along one axis.
const facingX = (x, y, z) => (a, b, d) => [x + d, y + b, z + a];
const facingY = (x, y, z) => (a, b, d) => [x + a, y + d, z + b];
const facingZ = (x, y, z) => (a, b, d) => [x + a, y + b, z + d];

/** A flat washer, seal or shell, `t` thick. `outer` can be a function of the angle; `from` and `to` leave a gap. */
const washer = (look, inner, outer, t, place, { from = 0, to = Math.PI * 2, columns = 24 } = {}) => sheet(look, (u, v) => {
    const a = from + (to - from) * u;
    const corner = Math.round(v * 4) % 4;
    const r = corner === 1 || corner === 2 ? (typeof outer === 'function' ? outer(a) : outer) : inner;
    return place(Math.cos(a) * r, Math.sin(a) * r, corner < 2 ? -t / 2 : t / 2);
}, columns, 4);

/** A turbo wheel: a hub with twisted blades. */
const bladed = (look, x, r, length, count, twist) => [
    cyl(look, r * 0.45, length, 'x', [x, TURBO.y, TURBO.z], r * 0.28, 12),
    circle(count, (a) => {
        const blade = box(look, [length * 0.9, r * 0.7, 0.0015], [0, r * 0.62, 0]);
        blade.geometry.rotateY(twist).rotateX(a).translate(x, TURBO.y, TURBO.z);
        return blade;
    }),
];

export const fittingsParts = {
    // ---------------------------------------------------------------------------------- Engine
    'rocker-arms': () => one([0, 0.37, 0.3], VALVES.map(([x, s]) => [
        // Valve tip at one end, hydraulic lifter at the other, and the cam runs on the roller between them.
        [-0.0048, 0.0048].map((o) => {
            const plate = box('steel', [0.0018, 0.008, 0.068], [0, 0, 0]);
            plate.geometry.rotateX(0.27 * s).translate(x + o, 0.766, 0.06 * s);
            return plate;
        }),
        box('steel', [0.0095, 0.004, 0.012], [x, 0.7745, 0.031 * s]), box('steel', [0.0095, 0.005, 0.012], [x, 0.7585, 0.088 * s]),
        cyl('alloy', 0.0085, 0.0065, 'x', [x, 0.7625, 0.06 * s], 0.0085, 10),
    ])),
    'hydraulic-lifters': () => one([0, 0.27, -0.45], VALVES.map(([x, s]) => [
        cyl('steel', 0.0065, 0.03, 'y', [x, 0.734, 0.088 * s], 0.0065, 9), cyl('dark', 0.004, 0.008, 'y', [x, 0.753, 0.088 * s], 0.0025, 7),
    ])),
    'cam-chain': () => {
        const x = 1.411;
        const r = 0.027;
        const straight = CAM.z * 2;
        const half = straight + Math.PI * r;
        const links = Array.from({ length: 42 }, (_, i) => {
            // Along the top, round the far sprocket, then the same again on the way back.
            const along = (i / 42) * half * 2;
            const way = along < half ? 1 : -1;
            const d = along % half;
            const a = Math.max(0, d - straight) / r;
            const link = box(i % 2 ? 'steel' : 'dark', [i % 2 ? 0.011 : 0.007, 0.006, 0.0095], [0, r, 0]);
            link.geometry.rotateX(a).translate(0, 0, Math.min(d, straight) - CAM.z);
            if (way < 0) link.geometry.rotateX(Math.PI);
            link.geometry.translate(x, CAM.y, 0);
            return link;
        });
        return one([-0.3, 0.42, 0], links, SIDES.map((s) => [cyl('steel', 0.022, 0.006, 'x', [x, CAM.y, CAM.z * s], 0.022, 16), circle(14, (a) => {
            const tooth = box('steel', [0.005, 0.006, 0.004], [0, 0.0235, 0]);
            tooth.geometry.rotateX(a).translate(x, CAM.y, CAM.z * s);
            return tooth;
        })]), box('plastic', [0.01, 0.005, 0.05], [x, 0.772, 0]), cyl('alloy', 0.008, 0.016, 'y', [x, 0.782, 0], 0.008, 12));
    },
    'cam-seals': () => one([0.24, 0.3, -0.15], washer('rubber', 0.0112, 0.019, 0.01, facingX(1.898, CAM.y, -CAM.z)), washer('steel', 0.019, 0.0225, 0.012, facingX(1.897, CAM.y, -CAM.z)), washer('copper', 0.0125, 0.0145, 0.003, facingX(1.904, CAM.y, -CAM.z))),
    'cam-cover-gasket': () => {
        const [front, back, side, turn] = [1.892, 1.388, 0.137, 0.02];
        const outline = [[front, side - turn], [front - turn, side], [1.64, side], [back + turn, side], [back, side - turn], [back, 0], [back, turn - side], [back + turn, -side], [1.64, -side], [front - turn, -side], [front, turn - side], [front, 0]];
        return one([0, 0.35, -0.3], pipe('rubber', 0.0035, [...outline, outline[0]].map(([x, z]) => [x, 0.784, z]), 6), [1.42, 1.53, 1.64, 1.75, 1.86].flatMap((x) => SIDES.map((s) => washer('rubber', 0.005, 0.0095, 0.005, facingY(x, 0.784, 0.145 * s), { columns: 12 }))));
    },
    'cylinder-head-bolts': () => one([0, 0.6, 0.35], [1.882, 1.76, 1.64, 1.52, 1.398].flatMap((x) => SIDES.map((s) => [
        cyl('steel', 0.0045, 0.14, 'y', [x, 0.67, 0.064 * s], 0.0045, 8), cyl('dark', 0.0052, 0.05, 'y', [x, 0.58, 0.064 * s], 0.0052, 8), cyl('steel', 0.011, 0.003, 'y', [x, 0.7415, 0.064 * s], 0.011, 12), cyl('steel', 0.008, 0.01, 'y', [x, 0.748, 0.064 * s], 0.008, 6),
    ]))),
    'piston-rings': () => one([0, 0.5, 0.6], CYLINDERS.map((x, i) => [['steel', 0.018, 0.0022], ['dark', 0.01, 0.0022], ['steel', 0.001, 0.0035]].map(([look, up, t], n) => washer(look, 0.0415, 0.0448, t, facingY(x, pistonTop(i) + up, 0), { from: n * 2.1 + 0.06, to: n * 2.1 + Math.PI * 2 - 0.06, columns: 20 })))),
    'big-end-bearings': () => one([0, -0.12, 0.6], CYLINDERS.map((x, i) => {
        const at = facingX(x, crankPin(i), 0);
        return [
            [0, Math.PI].map((from) => washer('copper', 0.0304, 0.033, 0.02, at, { from: from + 0.04, to: from + Math.PI - 0.04, columns: 10 })),
            washer('iron', 0.0332, 0.041, 0.019, at, { from: Math.PI, to: Math.PI * 2, columns: 10 }),
            SIDES.map((s) => [box('iron', [0.019, 0.016, 0.012], [x, crankPin(i) - 0.0085, 0.043 * s]), cyl('steel', 0.004, 0.05, 'y', [x, crankPin(i) + 0.004, 0.043 * s], 0.004, 8), cyl('steel', 0.0065, 0.007, 'y', [x, crankPin(i) - 0.02, 0.043 * s], 0.0065, 6)]),
        ];
    })),
    'main-bearings': () => one([0, -0.22, -0.5], [1.88, 1.76, 1.64, 1.52, 1.4].map((x) => [
        [0, Math.PI].map((from) => washer('copper', 0.0283, 0.0315, 0.02, facingX(x, CRANK, 0), { from: from + 0.04, to: from + Math.PI - 0.04, columns: 12 })),
        washer('iron', 0.0317, (a) => Math.min(0.058 / Math.abs(Math.cos(a) || 1), 0.05 / Math.abs(Math.sin(a) || 1)), 0.024, facingX(x, CRANK, 0), { from: Math.PI, to: Math.PI * 2, columns: 16 }),
        SIDES.map((s) => cyl('steel', 0.0075, 0.009, 'y', [x, 0.3655, 0.045 * s], 0.0075, 6)),
    ])),
    'crank-seals': () => [
        piece([0.4, -0.1, 0.12], washer('rubber', 0.0282, 0.037, 0.009, facingX(1.8985, CRANK, 0)), washer('steel', 0.037, 0.042, 0.011, facingX(1.8975, CRANK, 0)), washer('copper', 0.0295, 0.0315, 0.002, facingX(1.9035, CRANK, 0))),
        piece([-0.35, 0.1, 0.3], washer('rubber', 0.045, 0.056, 0.009, facingX(1.361, CRANK, 0)), washer('steel', 0.056, 0.062, 0.011, facingX(1.362, CRANK, 0)), washer('copper', 0.0465, 0.049, 0.002, facingX(1.3558, CRANK, 0))),
    ],
    'oil-spray-jets': () => one([0, 0.2, -0.75], CYLINDERS.map((x) => [
        box('steel', [0.024, 0.007, 0.012], [x + 0.004, 0.468, -0.06]), cyl('steel', 0.0055, 0.016, 'y', [x, 0.461, -0.06], 0.0055, 10), bolts([[x + 0.012, 0.475, -0.06]], 'y', 0.0045),
        pipe('copper', 0.0022, [[x, 0.47, -0.058], [x, 0.482, -0.054], [x, 0.488, -0.045], [x, 0.496, -0.036]], 6),
    ])),
    'bellhousing-bolts': () => one([-0.42, 0.06, 0], circle(8, (a) => {
        const [y, z] = [CRANK + Math.sin(a) * 0.177, Math.cos(a) * 0.177];
        return [cyl('steel', 0.006, 0.09, 'x', [1.345, y, z], 0.006, 8), cyl('steel', 0.014, 0.003, 'x', [1.2995, y, z], 0.014, 12), cyl('steel', 0.0105, 0.012, 'x', [1.292, y, z], 0.0105, 6)];
    }, Math.PI / 8)),
    'engine-cover-mounts': () => one([0, 0.63, 0.08], [[1.8, 0.1], [1.8, -0.085], [1.42, 0.028], [1.52, -0.085]].map(([x, z]) => [
        cyl('steel', 0.007, 0.006, 'y', [x, 0.845, z], 0.007, 6), cyl('steel', 0.0035, 0.014, 'y', [x, 0.854, z], 0.0035, 8), cyl('steel', 0.0055, 0.008, 'y', [x, 0.863, z], 0.004, 10),
        turned('rubber', [[0.007, 0], [0.014, 0], [0.014, 0.004], [0.01, 0.006], [0.01, 0.009], [0.014, 0.011], [0.014, 0.015], [0.007, 0.015]], 'y', [x, 0.8535, z], 16),
    ])),
    'starter-cover': () => {
        // A hood over the starter, cut away underneath where the engine mount comes through.
        const over = [[-0.176, 0.492], [-0.18, 0.515], [-0.2, 0.525], [-0.232, 0.523], [-0.253, 0.51], [-0.259, 0.488]];
        const low = (x) => (x > 1.44 && x < 1.56 ? 0.47 : 0.405);
        const across = (x, v, swell = 0) => {
            const at = v * over.length;
            const [z, y] = over[Math.min(Math.floor(at), over.length - 1)];
            const [z1, y1] = over[Math.floor(at) + 1] ?? [-0.26, low(x)];
            const f = at === over.length ? 1 : at % 1;
            const [pz, py] = at === over.length ? [-0.26, low(x)] : [z + (z1 - z) * f, y + (y1 - y) * f];
            return [x, py + swell * (py > 0.5 ? 1 : 0), pz - swell];
        };
        return one([0.05, 0.08, -0.65], sheet('rubber', (u, v) => across(1.388 + u * 0.186, v), 30, 12),
            sheet('rubber', (u, v) => { const [x, y, z] = across(1.574, u); return [x + 0.004 * (1 - v), y + (0.47 - y) * (1 - v), z + (-0.215 - z) * (1 - v)]; }, 12, 2),
            [1.4, 1.42, 1.565].map((x) => pipe('rubber', 0.003, [0.02, 0.17, 0.34, 0.5, 0.67, 0.84, 0.99].map((v) => across(x, v, 0.001)), 5)),
            box('dark', [0.02, 0.03, 0.008], [1.41, 0.44, -0.264]));
    },
    'vacuum-pipes': () => one([-0.2, 0.5, 0.25], pipe('rubber', 0.007, [[1.35, 0.842, -0.07], [1.345, 0.86, -0.068], [1.3, 0.868, -0.03], [1.23, 0.864, 0.1], [1.17, 0.84, 0.23], [1.1, 0.812, 0.305], [1.05, 0.805, 0.315]], 8),
        cyl('plastic', 0.0105, 0.018, 'y', [1.35, 0.843, -0.07], 0.0105, 12), cyl('lamp', 0.012, 0.028, 'x', [1.036, 0.805, 0.315], 0.012, 12), cyl('rubber', 0.016, 0.006, 'x', [1.024, 0.805, 0.315], 0.016, 12)),

    // ---------------------------------------------------------------------------------- Air
    'air-filter-element': () => one([0.3, 0.58, -0.35], sheet('lamp', (u, v) => [1.848 + u * 0.204, Math.round(u * 44) % 2 ? 0.655 : 0.688, -0.612 + v * 0.184], 44, 1),
        SIDES.map((s) => [box('rubber', [0.226, 0.012, 0.012], [1.95, 0.687, -0.52 + 0.097 * s]), box('rubber', [0.012, 0.012, 0.182], [1.95 + 0.107 * s, 0.687, -0.52]), box('rubber', [0.206, 0.03, 0.003], [1.95, 0.668, -0.52 + 0.0935 * s]), box('rubber', [0.003, 0.03, 0.184], [1.95 + 0.1035 * s, 0.668, -0.52])])),
    'intake-clips': () => one([0.45, 0.6, 0], [[0.762, -0.325], [0.785, 0]].map(([y, z]) => [
        washer('steel', 0.0436, 0.0452, 0.01, facingZ(1.963, y, z), { columns: 32 }), box('steel', [0.01, 0.016, 0.014], [2.012, y + 0.006, z]), cyl('steel', 0.0045, 0.03, 'y', [2.012, y + 0.004, z], 0.0045, 8), cyl('steel', 0.007, 0.007, 'y', [2.012, y - 0.014, z], 0.007, 6),
        Array.from({ length: 7 }, (_, i) => {
            const slot = box('dark', [0.001, 0.0016, 0.007], [0.0454, 0, 0]);
            slot.geometry.rotateZ(0.42 + i * 0.09).translate(1.963, y, z);
            return slot;
        }),
    ])),
    'inlet-gaskets': () => one([0, 0.06, -0.3], CYLINDERS.map((x) => [washer('rubber', 0.0205, 0.028, 0.005, facingZ(x, 0.727, -0.1735)), washer('coolantFill', 0.0215, 0.0245, 0.008, facingZ(x, 0.727, -0.1735))])),
    'turbo-shaft': () => one([0.12, 0.3, 0.85], cyl('steel', 0.0055, 0.13, 'x', [1.595, TURBO.y, TURBO.z], 0.0055, 10), bladed('hot', 1.54, 0.034, 0.026, 11, 0.5), bladed('alloy', 1.648, 0.032, 0.022, 12, -0.6), cyl('steel', 0.006, 0.007, 'x', [1.6645, TURBO.y, TURBO.z], 0.006, 6)),
    'vane-ring': () => one([-0.1, 0.12, 0.95], washer('steel', 0.037, 0.062, 0.003, facingX(1.553, TURBO.y, TURBO.z), { columns: 32 }), circle(11, (a) => {
        const vane = box('hot', [0.014, 0.0028, 0.018], [0, 0, 0]);
        vane.geometry.rotateX(0.55).translate(1.5445, 0.048, 0).rotateX(a).translate(0, TURBO.y, TURBO.z);
        const lever = box('steel', [0.002, 0.016, 0.004], [1.557, 0.054, 0]);
        lever.geometry.rotateX(a).translate(0, TURBO.y, TURBO.z);
        return [vane, lever];
    })),
    // ---------------------------------------------------------------------------------- Exhaust
    'exhaust-gaskets': () => one([0, 0.16, 0.42], CYLINDERS.map((x) => [
        washer('steel', 0.0235, (a) => Math.min(0.04 / Math.abs(Math.cos(a) || 1), 0.026 / Math.abs(Math.sin(a) || 1), 0.042), 0.0025, facingZ(x, 0.72, 0.1535), { columns: 32 }), washer('dark', 0.0245, 0.0275, 0.004, facingZ(x, 0.72, 0.1535)),
    ]), CYLINDERS.slice(1).map((x) => box('steel', [0.044, 0.012, 0.002], [x + 0.06, 0.72, 0.1535]))),

    // ---------------------------------------------------------------------------------- Fuel
    'water-in-fuel-sensor': () => one([0.2, 0.2, -0.5], cyl('plastic', 0.0125, 0.024, 'y', [1.87, 0.672, -0.262], 0.0125, 12), cyl('plastic', 0.0155, 0.008, 'y', [1.87, 0.673, -0.262], 0.0155, 6), [-0.004, 0.004].map((o) => cyl('copper', 0.0015, 0.018, 'y', [1.87 + o, 0.692, -0.262], 0.0015, 6)),
        box('dark', [0.022, 0.014, 0.018], [1.888, 0.666, -0.262]), pipe('power', 0.0025, [[1.898, 0.666, -0.262], [1.91, 0.68, -0.275], [1.9, 0.74, -0.315], [1.86, 0.8, -0.325]], 6)),
    'fuel-tank-seal': () => one([0, 0.12, 0.3], washer('rubber', 0.055, 0.066, 0.0022, facingY(-0.84, 0.4517, 0.36), { columns: 32 }), washer('steel', 0.0608, 0.074, 0.006, facingY(-0.84, 0.457, 0.36), { columns: 32 }), circle(6, (a) => {
        const tab = box('steel', [0.016, 0.012, 0.004], [0.07, 0.464, 0]);
        tab.geometry.rotateY(a).translate(-0.84, 0, 0.36);
        return tab;
    })),

    // ---------------------------------------------------------------------------------- Cooling and air con
    'expansion-cap': () => one([0.05, 0.62, -0.4], cyl('dark', 0.0355, 0.03, 'y', [1.47, 0.854, -0.285], 0.0345, 20), circle(16, (a) => {
        const rib = box('dark', [0.004, 0.026, 0.006], [0.036, 0.853, 0]);
        rib.geometry.rotateY(a).translate(1.47, 0, -0.285);
        return rib;
    }), cyl('lamp', 0.027, 0.002, 'y', [1.47, 0.87, -0.285], 0.027, 20), [[0.013, 0.02], [0.004, 0.03], [-0.005, 0.03], [-0.014, 0.018]].map(([x, w]) => box('dark', [0.003, 0.001, w], [1.47 + x, 0.8712, -0.285]))),
    'radiator-mounts': () => one([0.42, 0.3, 0], SIDES.map((s) => [
        turned('rubber', [[0.008, 0], [0.018, 0], [0.018, 0.003], [0.013, 0.005], [0.018, 0.007], [0.018, 0.01], [0.008, 0.01]], 'y', [2.138, 0.7605, 0.352 * s], 16), cyl('plastic', 0.0078, 0.014, 'y', [2.138, 0.766, 0.352 * s], 0.006, 10),
        turned('rubber', [[0.008, 0], [0.02, 0], [0.024, 0.004], [0.024, 0.016], [0.008, 0.016]], 'y', [2.145, 0.323, 0.36 * s], 16), cyl('plastic', 0.0078, 0.026, 'y', [2.145, 0.328, 0.36 * s], 0.0078, 10),
    ])),
    'expansion-valve': () => one([0.12, 0.62, 0.2], box('alloy', [0.034, 0.08, 0.05], [0.8055, 0.712, 0.166]), box('alloy', [0.006, 0.05, 0.062], [0.826, 0.71, 0.166]), cyl('steel', 0.017, 0.006, 'y', [0.8055, 0.755, 0.166], 0.017, 16), cyl('steel', 0.011, 0.007, 'y', [0.8055, 0.7615, 0.166], 0.006, 12),
        bolts([[0.831, 0.728, 0.142], [0.831, 0.692, 0.19]], 'x', 0.005), cyl('copper', 0.006, 0.006, 'y', [0.8055, 0.669, 0.166], 0.006, 6)),
    'coolant-level-sensor': () => one([0.05, 0.25, -0.5], cyl('dark', 0.013, 0.03, 'x', [1.71, 0.695, -0.37], 0.013, 16), cyl('plastic', 0.009, 0.05, 'x', [1.675, 0.695, -0.37], 0.009, 12),
        box('plastic', [0.022, 0.016, 0.02], [1.734, 0.695, -0.37]), pipe('power', 0.003, [[1.745, 0.695, -0.37], [1.765, 0.68, -0.38], [1.76, 0.6, -0.4]], 5)),

    'oil-temp-sensor': () => one([0.12, -0.12, -0.45], cyl('copper', 0.011, 0.012, 'z', [1.7, 0.3, -0.146], 0.011, 6), cyl('steel', 0.006, 0.02, 'z', [1.7, 0.3, -0.134]), cyl('plastic', 0.0095, 0.026, 'z', [1.7, 0.3, -0.165])),

    // ---------------------------------------------------------------------------------- Added from the workshop manual
    'balance-shafts': () => one([0, -0.38, 0.38], box('alloy', [0.3, 0.02, 0.13], [1.63, 0.312, 0], 0.005), SIDES.map((s) => [cyl('steel', 0.011, 0.33, 'x', [1.625, 0.345, 0.034 * s], 0.011, 16), [1.56, 1.7].map((x) => cyl('iron', 0.026, 0.06, 'x', [x, 0.338, 0.034 * s], 0.026, 20)), cyl('steel', 0.0335, 0.014, 'x', [1.467, 0.345, 0.034 * s], 0.0335, 28)]),
        [1.5, 1.59, 1.67, 1.76].flatMap((x) => SIDES.map((s) => cyl('steel', 0.006, 0.04, 'y', [x, 0.33, 0.058 * s], 0.006, 6)))),
    'oil-separator': () => one([0, 0.05, -0.55], box('plastic', [0.1, 0.11, 0.045], [1.51, 0.605, -0.212], 0.012), cyl('plastic', 0.022, 0.04, 'y', [1.51, 0.675, -0.212]), bolts([[1.47, 0.645, -0.237], [1.55, 0.565, -0.237]], 'z', 0.006),
        pipe('rubber', 0.008, [[1.54, 0.555, -0.212], [1.572, 0.51, -0.2], [1.572, 0.42, -0.19], [1.572, 0.36, -0.145]], 8), pipe('rubber', 0.01, [[1.465, 0.64, -0.21], [1.41, 0.7, -0.2], [1.402, 0.79, -0.17], [1.43, 0.835, -0.12]], 8)),
    // The engine mounts go soft at idle when this valve lets vacuum through. Its hose comes off the brake vacuum pipe.
    'mount-valve': () => one([-0.25, 0.35, 0.05], box('steel', [0.004, 0.09, 0.05], [1.372, 0.755, 0.075]), bolts([[1.367, 0.79, 0.075]], 'x', 0.007), box('plastic', [0.034, 0.05, 0.036], [1.352, 0.75, 0.075], 0.005), cyl('dark', 0.014, 0.03, 'y', [1.352, 0.79, 0.075], 0.014, 20),
        box('dark', [0.022, 0.018, 0.022], [1.33, 0.758, 0.075], 0.003), cyl('dark', 0.004, 0.018, 'z', [1.352, 0.742, 0.05], 0.004, 10),
        pipe('rubber', 0.0045, [[1.352, 0.808, 0.075], [1.35, 0.835, 0.075], [1.31, 0.855, 0.06], [1.27, 0.866, 0.04]], 8), cyl('plastic', 0.009, 0.026, 'x', [1.268, 0.867, 0.038], 0.009, 12)),
    'mount-hoses': () => one([-0.1, -0.3, -0.3], pipe('rubber', 0.0045, [[1.352, 0.742, 0.04], [1.335, 0.72, -0.02], [1.31, 0.63, -0.17], [1.33, 0.5, -0.29], [1.42, 0.39, -0.33], [1.5, 0.375, -0.33]], 8),
        pipe('rubber', 0.0045, [[1.5, 0.37, -0.332], [1.43, 0.33, -0.29], [1.39, 0.24, -0.17], [1.375, 0.225, 0], [1.39, 0.24, 0.17], [1.43, 0.33, 0.29], [1.5, 0.375, 0.33]], 8), SIDES.map((s) => cyl('dark', 0.0075, 0.02, 'z', [1.5, 0.375, 0.332 * s], 0.0075, 12))),
    'egr-bypass': () => one([0, 0.4, 0.5], cyl('steel', 0.024, 0.02, 'y', [1.78, 0.682, 0.325], 0.024, 28), cyl('steel', 0.018, 0.01, 'y', [1.78, 0.697, 0.325], 0.01), cyl('steel', 0.003, 0.04, 'y', [1.78, 0.66, 0.325], 0.003, 8), cyl('dark', 0.004, 0.018, 'x', [1.765, 0.703, 0.325], 0.004, 10)),
    'egr-regulator': () => one([0.05, 0.1, -0.5], box('plastic', [0.045, 0.036, 0.034], [1.65, 0.645, -0.2], 0.005), cyl('dark', 0.013, 0.03, 'x', [1.687, 0.645, -0.2], 0.013, 20), [0.636, 0.654].map((y) => cyl('dark', 0.003, 0.014, 'x', [1.709, y, -0.2], 0.003, 8)), bolts([[1.64, 0.67, -0.205]], 'z', 0.005)),
    'catalytic-converter': () => one([0.12, -0.02, 0.6], cyl('hot', 0.076, 0.1, 'x', [1.415, 0.5, 0.3]), cyl('hot', 0.076, 0.045, 'x', [1.487, 0.5, 0.3], 0.042), pipe('hot', 0.04, [[1.5, 0.5, 0.3], [1.535, 0.52, 0.295], [1.54, 0.6, 0.275]], 12), ring('steel', 0.079, 0.005, 'x', [1.368, 0.5, 0.3]), ring('steel', 0.043, 0.005, 'y', [1.54, 0.6, 0.275]),
        [0, 2.1, 4.2].map((a) => cyl('steel', 0.006, 0.022, 'x', [1.364, 0.5 + Math.cos(a) * 0.084, 0.3 + Math.sin(a) * 0.084], 0.006, 6))),
    'oxygen-sensor': () => one([0.1, 0.1, 0.78], cyl('copper', 0.01, 0.014, 'z', [1.54, 0.555, 0.335], 0.01, 6), cyl('steel', 0.007, 0.04, 'z', [1.54, 0.555, 0.362]), pipe('power', 0.003, [[1.54, 0.555, 0.38], [1.51, 0.6, 0.42], [1.42, 0.72, 0.42]], 6)),
    'fuel-pressure-valve': () => one([-0.15, 0.55, -0.2], cyl('steel', 0.012, 0.02, 'x', [1.42, 0.795, -0.155], 0.012, 6), cyl('dark', 0.015, 0.026, 'x', [1.398, 0.795, -0.155], 0.015, 20), box('plastic', [0.018, 0.02, 0.022], [1.396, 0.818, -0.155], 0.003)),
    // From Jaguar's parts catalogue. The drier sits in the condenser's right-hand end and the switch on the driver's side catch.
    'receiver-drier': () => one([0.3, 0.1, 0.2], cyl('alloy', 0.02, 0.24, 'y', [2.205, 0.55, 0.378], 0.02, 16), cyl('dark', 0.021, 0.018, 'y', [2.205, 0.678, 0.378], 0.021, 16),
        [0.47, 0.63].map((y) => cyl('alloy', 0.006, 0.024, 'z', [2.205, y, 0.36]))),
    'bonnet-switch': () => one([0.2, 0.5, 0.1], box('dark', [0.028, 0.022, 0.02], [2.12, 0.645, 0.37], 0.003), cyl('plastic', 0.004, 0.014, 'y', [2.12, 0.662, 0.37]),
        box('plastic', [0.016, 0.012, 0.014], [2.12, 0.628, 0.356], 0.002), pipe('dark', 0.003, [[2.12, 0.622, 0.35], [2.1, 0.6, 0.33], [2.04, 0.58, 0.3]])),
    'washer-level-sensor': () => one([-0.05, 0.15, 0.3], ring('rubber', 0.013, 0.004, 'z', [1.02, 0.38, 0.658]), cyl('dark', 0.01, 0.03, 'z', [1.02, 0.38, 0.648]),
        box('plastic', [0.022, 0.018, 0.016], [1.02, 0.38, 0.627], 0.003)),
    'heater-pump': () => one([0, 0.3, 0.1], cyl('dark', 0.024, 0.075, 'x', [1.1, 0.756, 0.156], 0.024, 16), cyl('steel', 0.019, 0.025, 'x', [1.05, 0.756, 0.156], 0.019, 16),
        ring('rubber', 0.027, 0.006, 'x', [1.1, 0.756, 0.156]), box('steel', [0.05, 0.004, 0.07], [1.1, 0.728, 0.156]), box('plastic', [0.02, 0.016, 0.018], [1.06, 0.784, 0.156], 0.002)),
    'gearbox-breather': () => one([0, 0.25, 0.15], cyl('plastic', 0.009, 0.016, 'y', [0.95, 0.518, 0.06], 0.009, 12),
        pipe('rubber', 0.004, [[0.95, 0.525, 0.06], [0.955, 0.58, 0.075], [1.0, 0.635, 0.11], [1.1, 0.655, 0.13]], 8)),
    'fuel-temp-sensor': () => one([0.05, 0.2, -0.55], pipe('fuel', 0.006, [[1.66, 0.6, -0.33], [1.72, 0.61, -0.33], [1.78, 0.6, -0.33]], 8), cyl('copper', 0.008, 0.02, 'y', [1.72, 0.625, -0.33], 0.008, 6), box('plastic', [0.02, 0.022, 0.016], [1.72, 0.646, -0.33], 0.003)),
};
