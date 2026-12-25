// The 3D view: builds the car, draws it, and handles looking around, picking parts and highlighting.
// It only draws a frame when something has changed, so an idle page uses no power.

import {
    AmbientLight, Box3, DirectionalLight, DoubleSide, EdgesGeometry, GridHelper, Group, LineBasicMaterial,
    LineSegments, Mesh, MeshStandardMaterial, PerspectiveCamera, PMREMGenerator, Raycaster, Scene, Sphere,
    Vector2, Vector3, WebGLRenderer,
} from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';
import { bodyParts } from './body';
import { cabinParts } from './cabin';
import { detailParts } from './details';
import { fittingsParts } from './fittings';
import { placed } from './layout';
import { mechanicalParts } from './mechanics';
import { modulesParts } from './modules';
import { runningParts } from './running';
import { LOOKS } from './shapes';
import { trimParts } from './trim';

/** Colours that go with the page, by day and with night vision on (see night.css). */
const PALETTES = {
    day: { ink: '#141414', faded: '#3c4a44', active: '#b3201c', linked: '#d08a35' },
    night: { ink: '#d5e5d1', faded: '#a9cfa8', active: '#50e028', linked: '#d08a35' },
};
const page = document.documentElement;
const paletteOfThePage = () => PALETTES[page.classList.contains('night') ? 'night' : 'day'];

/** Camera positions: what to look at, how much to fit in, and where from. */
const VIEWS = {
    car: { centre: [-0.05, 0.62, 0], radius: 2.35, from: [0.85, 0.42, 1] },
    engine: { centre: [1.68, 0.6, 0], radius: 0.66, from: [0.6, 0.95, 0.75] },
    front: { centre: [1.2, 0.6, 0], radius: 1.35, from: [1, 0.22, 0.12] },
    side: { centre: [-0.05, 0.65, 0], radius: 2.35, from: [0, 0.12, 1] },
    rear: { centre: [-1.5, 0.55, 0], radius: 1.35, from: [-1, 0.45, 0.7] },
    under: { centre: [-0.05, 0.35, 0], radius: 2.35, from: [0, -1, 0.16] },
};

/** How each state changes a surface: "active" is the part being looked at, "linked" the others with the same fault. */
const STATES = {
    normal: { line: 0.32 },
    xray: { colour: 'faded', opacity: 0.085, line: 0.3 },
    ghost: { colour: 'faded', opacity: 0.02, line: 0.055 },
    linked: { colour: 'linked', line: 0.5 },
    active: { colour: 'active', glow: 0.35, line: 0.7 },
};

const materials = new Map();
let palette = paletteOfThePage();

function surface(look, state) {
    const key = `${look}:${state}`;
    if (!materials.has(key)) {
        const [colour, metalness, roughness, opacity = 1] = LOOKS[look];
        const style = STATES[state];
        const alpha = style.opacity ?? (state === 'normal' ? opacity : 1);
        materials.set(key, new MeshStandardMaterial({
            color: style.colour ? palette[style.colour] : colour,
            metalness: style.colour ? 0.1 : metalness,
            roughness: style.colour ? 0.6 : roughness,
            emissive: style.glow ? palette[style.colour] : '#000000',
            emissiveIntensity: style.glow ?? 0,
            transparent: alpha < 1,
            opacity: alpha,
            depthWrite: alpha === 1,
            side: DoubleSide,
            // Leaves the outlines sitting cleanly on top of the surface.
            polygonOffset: true,
            polygonOffsetFactor: 1,
            polygonOffsetUnits: 1,
        }));
    }
    return materials.get(key);
}

function outline(state) {
    const key = `line:${state}`;
    if (!materials.has(key)) {
        materials.set(key, new LineBasicMaterial({ color: palette.ink, transparent: true, opacity: STATES[state].line, depthWrite: false }));
    }
    return materials.get(key);
}

/** Give everything that has been drawn so far the colours of the other palette. */
function repaint() {
    palette = paletteOfThePage();

    materials.forEach((material, key) => {
        const [look, state] = key.split(':');
        if (look === 'line') return material.color.set(palette.ink);

        const { colour, glow } = STATES[state];
        if (colour) material.color.set(palette[colour]);
        if (glow) material.emissive.set(palette[colour]);
    });
}

/** Join shapes into one geometry, keeping only what every shape has. */
function join(geometries) {
    return mergeGeometries(geometries.map((geometry) => {
        const flat = geometry.index ? geometry.toNonIndexed() : geometry;
        flat.deleteAttribute('uv');
        return flat;
    }));
}

function buildPart(id, build) {
    const part = { id, group: new Group(), pieces: [] };

    for (const { explode, shapes } of build()) {
        const group = new Group();
        const byLook = groupByLook(shapes);

        byLook.forEach((list, look) => {
            const mesh = new Mesh(join(list.map((s) => s.geometry)), surface(look, 'normal'));
            mesh.userData = { id, look };
            const edged = list.filter((s) => !s.smooth);
            if (edged.length) {
                const lines = new LineSegments(new EdgesGeometry(join(edged.map((s) => s.geometry)), 32), outline('normal'));
                lines.raycast = () => {};
                mesh.add(lines);
            }
            group.add(mesh);
        });

        part.pieces.push({ group, explode: new Vector3(...explode) });
        part.group.add(group);
    }

    return part;
}

function groupByLook(shapes) {
    const groups = new Map();
    shapes.forEach((s) => groups.set(s.look, [...(groups.get(s.look) ?? []), s]));
    return groups;
}

/**
 * @param {HTMLElement} stage  The element to draw in.
 * @param {{ systems: Record<string, string>, onPick: (id: string) => void, onHover: (id: string | null, x: number, y: number) => void }} options
 *        `systems` maps each part to its system.
 */
export function createViewer(stage, { systems, onPick, onHover }) {
    const renderer = new WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.domElement.className = 'absolute inset-0 size-full';
    stage.prepend(renderer.domElement);
    const canvas = renderer.domElement;

    const scene = new Scene();
    const camera = new PerspectiveCamera(30, 1, 0.05, 60);
    const controls = new OrbitControls(camera, canvas);
    controls.minDistance = 0.25;
    controls.maxDistance = 16;
    controls.enableZoom = false;

    const environment = new PMREMGenerator(renderer);
    scene.environment = environment.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environmentIntensity = 0.55;
    environment.dispose();
    scene.add(new AmbientLight('#ffffff', 0.5));
    const sun = new DirectionalLight('#ffffff', 1.6);
    sun.position.set(3, 6, 4);
    scene.add(sun);

    // The lines take the colour of their material, so they can change with the page.
    const floor = new GridHelper(9, 18, '#ffffff', '#ffffff');
    floor.material.color.set(palette.ink);
    floor.material.transparent = true;
    floor.material.opacity = 0.09;
    floor.material.depthWrite = false;
    scene.add(floor);

    const builders = {
        ...placed({ ...bodyParts, ...mechanicalParts, ...detailParts }),
        ...trimParts, ...cabinParts, ...fittingsParts, ...runningParts, ...modulesParts,
    };
    const parts = new Map(Object.entries(builders).map(([id, build]) => [id, buildPart(id, build)]));
    parts.forEach((part) => scene.add(part.group));

    // ------------------------------------------------------------------------------ Drawing
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const state = { body: 'xray', off: new Set(), focus: new Set(), active: null, explode: 0 };
    let queued = false;
    let flight = null;

    const draw = () => {
        if (queued) return;
        queued = true;
        requestAnimationFrame((now) => {
            queued = false;
            if (flight) fly(now);
            controls.update();
            renderer.render(scene, camera);
        });
    };
    controls.addEventListener('change', draw);

    const resize = () => {
        const { clientWidth, clientHeight } = stage;
        if (!clientWidth || !clientHeight) return;
        renderer.setSize(clientWidth, clientHeight, false);
        camera.aspect = clientWidth / clientHeight;
        camera.updateProjectionMatrix();
        draw();
    };
    new ResizeObserver(resize).observe(stage);
    resize();

    // Night vision was switched on or off.
    new MutationObserver(() => {
        if (palette === paletteOfThePage()) return;
        repaint();
        floor.material.color.set(palette.ink);
        draw();
    }).observe(page, { attributeFilter: ['class'] });

    const isShown = (id) => {
        if (state.focus.has(id)) return true;
        return systems[id] === 'body' ? state.body !== 'hidden' : !state.off.has(systems[id]);
    };

    const stateOf = (id) => {
        if (id === state.active) return 'active';
        if (state.focus.has(id)) return 'linked';
        if (state.focus.size) return 'ghost';
        return systems[id] === 'body' && state.body === 'xray' ? 'xray' : 'normal';
    };

    const refresh = () => {
        parts.forEach((part, id) => {
            const look = stateOf(id);
            part.group.visible = isShown(id);
            part.group.traverse((object) => {
                if (object.isMesh) object.material = surface(object.userData.look, look);
                if (object.isLineSegments) object.material = outline(look);
            });
        });
        draw();
    };

    // ------------------------------------------------------------------------------ Camera
    const easeInOut = (t) => (t < 0.5 ? 4 * t ** 3 : 1 - (-2 * t + 2) ** 3 / 2);

    function fly(now) {
        const t = Math.min(1, (now - flight.start) / 700);
        const e = easeInOut(t);
        controls.target.lerpVectors(flight.targetFrom, flight.targetTo, e);
        // Swing round the car rather than cutting through it.
        const offset = flight.offsetFrom.clone().normalize().lerp(flight.offsetTo.clone().normalize(), e);
        if (offset.lengthSq() < 0.001) offset.set(0.01, 1, 0.01);
        offset.setLength(flight.offsetFrom.length() * (1 - e) + flight.offsetTo.length() * e);
        camera.position.copy(controls.target).add(offset);
        if (t < 1) draw();
        else flight = null;
    }

    const moveTo = (centre, radius, from, instant = false) => {
        const vertical = (camera.fov * Math.PI) / 360;
        const horizontal = Math.atan(Math.tan(vertical) * camera.aspect);
        // The car is longer than it's tall, so wide views can sit a little closer.
        const closeness = camera.aspect > 1.1 ? 0.92 : 1.05;
        const offset = new Vector3(...from).setLength((radius / Math.sin(Math.min(vertical, horizontal))) * closeness);

        if (instant || reducedMotion.matches) {
            flight = null;
            controls.target.copy(centre);
            camera.position.copy(centre).add(offset);
        } else {
            flight = {
                start: performance.now(),
                targetFrom: controls.target.clone(), targetTo: centre.clone(),
                offsetFrom: camera.position.clone().sub(controls.target), offsetTo: offset,
            };
        }
        draw();
    };

    const lookAt = (ids) => {
        const box = new Box3();
        ids.forEach((id) => {
            const part = parts.get(id);
            const all = new Box3().setFromObject(part.group);
            // A part repeated round the car (discs, wheels): go to the first one, not the gap between them.
            const spread = all.getSize(new Vector3()).length() > 1.4 && part.pieces.length > 1;
            box.union(spread && ids.length === 1 ? new Box3().setFromObject(part.pieces[0].group) : all);
        });
        const { center, radius } = box.getBoundingSphere(new Sphere());
        const lengthways = center.x > 0.7 ? 0.7 : center.x < -0.9 ? -0.7 : 0.25;
        const height = center.y < 0.36 && Math.abs(center.z) < 0.5 ? -0.45 : 0.55;
        moveTo(center, Math.max(radius * 1.8, 0.38), [lengthways, height, center.z < -0.04 ? -1 : 1]);
    };

    const setView = (name, instant = false) => {
        const { centre, radius, from } = VIEWS[name];
        moveTo(new Vector3(...centre), radius * (1 + state.explode * 0.35), from, instant);
    };

    // ------------------------------------------------------------------------------ Picking
    const raycaster = new Raycaster();
    const pointer = new Vector2();

    const partAt = (event) => {
        const bounds = canvas.getBoundingClientRect();
        pointer.set(((event.clientX - bounds.left) / bounds.width) * 2 - 1, -((event.clientY - bounds.top) / bounds.height) * 2 + 1);
        raycaster.setFromCamera(pointer, camera);
        const shown = [...parts.values()].filter((part) => part.group.visible).map((part) => part.group);
        const hits = raycaster.intersectObjects(shown).map((hit) => hit.object.userData.id);
        // See-through things only count when there's nothing solid behind them.
        const seeThrough = (id) => ['xray', 'ghost'].includes(stateOf(id)) && (state.focus.size === 0 || systems[id] === 'body');
        return hits.find((id) => state.focus.has(id)) ?? hits.find((id) => !seeThrough(id)) ?? hits[0] ?? null;
    };

    let pressed = null;
    let hovering = null;

    canvas.addEventListener('pointerdown', (event) => {
        pressed = [event.clientX, event.clientY];
        flight = null;
        onHover(null);
        // The wheel scrolls the page until you've clicked into the model; then it zooms.
        controls.enableZoom = true;
        stage.setAttribute('data-lenis-prevent', '');
    });
    canvas.addEventListener('pointerup', (event) => {
        if (pressed && Math.hypot(event.clientX - pressed[0], event.clientY - pressed[1]) < 6) {
            const id = partAt(event);
            if (id) onPick(id);
        }
        pressed = null;
    });
    canvas.addEventListener('pointermove', (event) => {
        if (pressed || event.pointerType === 'touch' || hovering) return;
        hovering = requestAnimationFrame(() => {
            hovering = null;
            if (pressed) return;
            const id = partAt(event);
            const bounds = canvas.getBoundingClientRect();
            canvas.style.cursor = id ? 'pointer' : 'grab';
            onHover(id, event.clientX - bounds.left, event.clientY - bounds.top);
        });
    });
    canvas.addEventListener('pointerleave', (event) => {
        if (hovering) cancelAnimationFrame(hovering);
        hovering = null;
        onHover(null);
        if (event.pointerType === 'touch') return;
        controls.enableZoom = false;
        stage.removeAttribute('data-lenis-prevent');
    });

    setView('car', true);
    refresh();

    return {
        /** Highlight parts and fade the rest. `active` is the one to look at; without it, show them all. */
        focus(ids, active = null) {
            state.focus = new Set(ids.filter((id) => parts.has(id)));
            state.active = active;
            refresh();
            if (state.focus.size) lookAt(active ? [active] : [...state.focus]);
        },
        setView,
        setBody(mode) {
            state.body = mode;
            refresh();
        },
        setSystem(system, on) {
            on ? state.off.delete(system) : state.off.add(system);
            refresh();
        },
        setExplode(amount) {
            state.explode = amount;
            parts.forEach((part) => part.pieces.forEach(({ group, explode }) => group.position.copy(explode).multiplyScalar(amount)));
            draw();
        },
        zoom(factor) {
            flight = null;
            const offset = camera.position.clone().sub(controls.target);
            offset.setLength(Math.min(controls.maxDistance, Math.max(controls.minDistance, offset.length() * factor)));
            camera.position.copy(controls.target).add(offset);
            draw();
        },
        partIds: [...parts.keys()],
    };
}
