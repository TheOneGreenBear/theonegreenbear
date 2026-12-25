// Building blocks for the car model. Every helper returns { geometry, look }, where `look` names a
// surface in LOOKS. Rings and pipes are also `smooth`: outlining their facets would hide the colour.
// A part is one or more pieces; each piece is a list of shapes that move together
// when the model is exploded.
//
// Units are metres. x points to the front of the car, y up, z to the driver's side (right-hand drive).
// x = 0 is roughly the middle of the car and y = 0 is the ground.

import {
    BoxGeometry, BufferGeometry, CatmullRomCurve3, CylinderGeometry, ExtrudeGeometry, Float32BufferAttribute,
    LatheGeometry, Path, Shape, SphereGeometry, TorusGeometry, TubeGeometry, Vector2, Vector3,
} from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';

/** Surfaces: colour, metalness, roughness and (for glass) opacity. */
export const LOOKS = {
    paint: ['#2f4437', 0.45, 0.38],
    glass: ['#8fa3a0', 0.1, 0.1, 0.35],
    lamp: ['#e9ece4', 0.2, 0.15],
    lampRed: ['#7d2320', 0.1, 0.3],
    trim: ['#23262a', 0.2, 0.7],
    leather: ['#6d5b48', 0, 0.8],
    steel: ['#9a9fa1', 0.75, 0.4],
    dark: ['#4a4e50', 0.5, 0.55],
    alloy: ['#c3c6c4', 0.6, 0.42],
    iron: ['#6c6460', 0.5, 0.7],
    hot: ['#8d6a52', 0.6, 0.55],
    rubber: ['#1d1e1f', 0, 0.9],
    plastic: ['#33373a', 0.05, 0.75],
    air: ['#5b7a8c', 0.1, 0.6],
    coolantFill: ['#d9682c', 0.05, 0.5],
    fuel: ['#b08a3c', 0.35, 0.5],
    coolant: ['#4d8a84', 0.1, 0.6],
    power: ['#c96f2b', 0.1, 0.6],
    copper: ['#b4713f', 0.7, 0.4],
    belt: ['#17181a', 0, 0.95],
};

const shape = (geometry, look, smooth = false) => ({ geometry, look, smooth });

const alongAxis = (geometry, axis) => {
    if (axis === 'x') geometry.rotateZ(-Math.PI / 2);
    if (axis === 'z') geometry.rotateX(Math.PI / 2);
    return geometry;
};

/** A box of size [length, height, width] centred at [x, y, z]; `round` softens the edges. */
export function box(look, [l, h, w], [x, y, z], round = 0) {
    const geometry = round ? new RoundedBoxGeometry(l, h, w, 2, round) : new BoxGeometry(l, h, w);
    return shape(geometry.translate(x, y, z), look);
}

/** A cylinder, or a cone when `r2` (the radius at the far end of the axis) is given. */
export function cyl(look, r, length, axis, [x, y, z], r2 = r, sides = 24) {
    return shape(alongAxis(new CylinderGeometry(r2, r, length, sides), axis).translate(x, y, z), look);
}

export function ball(look, r, [x, y, z], [sx, sy, sz] = [1, 1, 1]) {
    return shape(new SphereGeometry(r, 20, 14).scale(sx, sy, sz).translate(x, y, z), look);
}

/** A ring of radius `r` and thickness `t` whose hole faces along `axis`. */
export function ring(look, r, t, axis, [x, y, z]) {
    const geometry = new TorusGeometry(r, t, 8, 32);
    if (axis === 'x') geometry.rotateY(Math.PI / 2);
    if (axis === 'y') geometry.rotateX(Math.PI / 2);
    return shape(geometry.translate(x, y, z), look, true);
}

/** A pipe, hose or wire through a list of points. */
export function pipe(look, r, points, sides = 8) {
    const curve = new CatmullRomCurve3(points.map((p) => new Vector3(...p)), false, 'catmullrom', 0.35);
    return shape(new TubeGeometry(curve, Math.max(8, points.length * 7), r, sides), look, true);
}

/** A turned shape: `profile` is a list of [radius, distance along the axis]. */
export function turned(look, profile, axis, [x, y, z], segments = 40) {
    const geometry = new LatheGeometry(profile.map(([r, d]) => new Vector2(r, d)), segments);
    return shape(alongAxis(geometry, axis).translate(x, y, z), look);
}

/** Hexagon bolt heads at each point, facing along `axis`. */
export function bolts(points, axis, r = 0.008, look = 'steel') {
    return points.map((p) => cyl(look, r, r * 1.2, axis, p, r, 6));
}

/** A coil spring standing on [x, y, z]. */
export function coil(look, r, wire, height, turns, [x, y, z]) {
    const points = [];
    for (let i = 0; i <= turns * 12; i++) {
        const a = (i / 12) * Math.PI * 2;
        points.push([x + Math.cos(a) * r, y + (i / (turns * 12)) * height, z + Math.sin(a) * r]);
    }
    const curve = new CatmullRomCurve3(points.map((p) => new Vector3(...p)));
    return shape(new TubeGeometry(curve, turns * 24, wire, 6), look, true);
}

/** The outline of a belt pulled tight round some pulleys ([z, y, radius]): their convex hull. */
function hull(pulleys, extra) {
    const points = pulleys.flatMap(([z, y, r]) =>
        Array.from({ length: 28 }, (_, i) => {
            const a = (i / 28) * Math.PI * 2;
            return [-z + Math.cos(a) * (r + extra), y + Math.sin(a) * (r + extra)];
        }),
    ).sort((a, b) => a[0] - b[0] || a[1] - b[1]);
    const cross = (o, a, b) => (a[0] - o[0]) * (b[1] - o[1]) - (a[1] - o[1]) * (b[0] - o[0]);
    const half = (list) => {
        const out = [];
        for (const p of list) {
            while (out.length > 1 && cross(out[out.length - 2], out[out.length - 1], p) <= 0) out.pop();
            out.push(p);
        }
        return out.slice(0, -1);
    };
    return [...half(points), ...half([...points].reverse())].map(([a, b]) => new Vector2(a, b));
}

/** A belt round pulleys on the front of the engine, at distance `x` and `width` wide. */
export function belt(pulleys, x, width, thickness = 0.006) {
    const outline = new Shape(hull(pulleys, thickness));
    outline.holes.push(new Path(hull(pulleys, 0)));
    const geometry = new ExtrudeGeometry(outline, { depth: width, bevelEnabled: false });
    return shape(geometry.rotateY(Math.PI / 2).translate(x, 0, 0), 'belt');
}

/**
 * A curved sheet. `at(u, v)` returns a point for u and v from 0 to 1. With `mirror`, the same sheet is
 * added on the other side of the car.
 */
export function sheet(look, at, columns, rows, mirror = false) {
    const position = [];
    const index = [];

    for (const side of mirror ? [1, -1] : [1]) {
        const start = position.length / 3;
        for (let i = 0; i <= columns; i++) {
            for (let j = 0; j <= rows; j++) {
                const [x, y, z] = at(i / columns, j / rows);
                position.push(x, y, z * side);
            }
        }
        for (let i = 0; i < columns; i++) {
            for (let j = 0; j < rows; j++) {
                const a = start + i * (rows + 1) + j;
                const b = a + rows + 1;
                index.push(...(side === 1 ? [a, a + 1, b, b, a + 1, b + 1] : [a, b, a + 1, b, b + 1, a + 1]));
            }
        }
    }

    const geometry = new BufferGeometry();
    geometry.setAttribute('position', new Float32BufferAttribute(position, 3));
    geometry.setIndex(index);
    geometry.computeVertexNormals();
    return shape(geometry, look);
}

/** A group of shapes that move by `explode` (in metres) when the model is pulled apart. */
export const piece = (explode, ...shapes) => ({ explode, shapes: shapes.flat(Infinity) });
