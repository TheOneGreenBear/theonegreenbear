// Where the engine and gearbox sit. The shapes were first drawn round an engine that was too far back.
// Measured from an engine bay photo, against the front struts and the radiator panel, everything bolted to
// the engine belongs 24 cm further forward. Parts that join the engine to the car stretch to reach it.

const ENGINE = 0.24;

const FIXED = [
    // The engine, and what bolts to it.
    [ENGINE, `engine-block cylinder-head cam-cover pistons sump oil-filter timing-belt timing-cover crank-pulley aux-belt
        vacuum-pump crank-sensor cam-sensor oil-pressure-switch camshafts valves head-gasket flywheel oil-pump oil-cooler
        oil-level-sensor sump-plug timing-tensioner breather turbo turbo-actuator map-sensor throttle-body inlet-manifold
        air-temp-sensor turbo-oil-pipes turbo-heatshield swirl-actuator exhaust-manifold dpf dpf-pressure-sensor
        exhaust-temp-sensors fuel-filter hp-pump fuel-rail rail-pressure-sensor injectors leak-off-pipes injector-seals
        injector-clamps fuel-pipes-hp fuel-metering-valve water-pump thermostat coolant-temp-sensor ac-compressor
        alternator starter glow-plugs pas-pump torque-converter gearbox gearbox-sump gearbox-mount gearbox-control
        gearbox-plugs gearbox-connector`],
    [0.08, 'engine-mounts'],
    [0.115, 'radiator condenser cooling-fan fan-module'],
    [0.05, 'intercooler'],
];

/** [x, how far forward] pairs: parts run straight between them. */
const BAY = [[0.98, 0], [1.2, ENGINE], [1.72, ENGINE], [1.95, 0.12], [2.2, 0.1]];
const FLOOR = [[-0.5, 0], [0.2, ENGINE]];

const STRETCHED = [
    [BAY, 'wiring-loom coolant-hoses heater-hoses ac-pipes ac-pressure-sensor earth-straps'],
    [FLOOR, 'propshaft prop-coupling exhaust-pipe flexi-pipe exhaust-clamps exhaust-heatshields fuel-lines'],
    [[...FLOOR, [1.7, ENGINE], [2.0, 0.12]], 'gearbox-cooler'],
];

const offsetAt = (points, x) => {
    if (x <= points[0][0]) return points[0][1];
    for (let i = 1; i < points.length; i++) {
        const [[x0, from], [x1, to]] = [points[i - 1], points[i]];
        if (x <= x1) return from + ((to - from) * (x - x0)) / (x1 - x0);
    }
    return points[points.length - 1][1];
};

const offsets = new Map([
    ...FIXED.flatMap(([by, keys]) => keys.split(/\s+/).map((key) => [key, () => by])),
    ...STRETCHED.flatMap(([points, keys]) => keys.split(' ').map((key) => [key, (x) => offsetAt(points, x)])),
]);

/** Takes `{ key: () => pieces }` and moves each part that belongs further forward. */
export const placed = (parts) => Object.fromEntries(Object.entries(parts).map(([key, build]) => {
    const offset = offsets.get(key);
    if (!offset) return [key, build];

    return [key, () => build().map((part) => {
        part.shapes.forEach(({ geometry }) => {
            const position = geometry.getAttribute('position');
            for (let i = 0; i < position.count; i++) position.setX(i, position.getX(i) + offset(position.getX(i)));
        });
        return part;
    })];
}));
