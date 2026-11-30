/**
 * WebGL scenes for the storefront (three.js, loaded on demand by motion.js).
 *
 * <div data-3d-scene="mabkhara"></div>  electric mabkhara with rising bakhoor smoke
 * <div data-3d-scene="silk"></div>      slowly flowing fabric, like an abaya in the wind
 * <div data-3d-scene="stars"></div>     floating eight-point stars in oud gold
 *
 * Optional: data-3d-theme="dark" for scenes placed on a charcoal background.
 * Rendering pauses when the scene is off screen or the tab is hidden, and
 * prefers-reduced-motion renders a single still frame.
 */
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const COLORS = {
    charcoal: 0x1f1d20,
    sand: 0xf4eee4,
    terracotta: 0xd86945,
    gold: 0xcda66b,
    goldDeep: 0x8c6d3f,
};

function supportsWebGL() {
    try {
        const canvas = document.createElement('canvas');
        return !!(window.WebGLRenderingContext && (canvas.getContext('webgl2') || canvas.getContext('webgl')));
    } catch {
        return false;
    }
}

function createStage(container) {
    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;
    renderer.domElement.setAttribute('aria-hidden', 'true');
    container.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    const pmrem = new THREE.PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    pmrem.dispose();

    const camera = new THREE.PerspectiveCamera(35, 1, 0.1, 100);

    return { renderer, scene, camera };
}

function softDotTexture() {
    const size = 128;
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = size;
    const ctx = canvas.getContext('2d');
    const g = ctx.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);
    g.addColorStop(0, 'rgba(255,255,255,1)');
    g.addColorStop(0.35, 'rgba(255,255,255,0.45)');
    g.addColorStop(1, 'rgba(255,255,255,0)');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, size, size);
    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    return texture;
}

/* ------------------------------------------------------------------ */
/* Mabkhara: lathe-turned incense burner + shader smoke                */
/* ------------------------------------------------------------------ */
function buildMabkhara({ scene, camera }, dark) {
    camera.position.set(0, 2.3, 9.2);
    camera.lookAt(0, 2, 0);

    const group = new THREE.Group();
    scene.add(group);

    const gold = new THREE.MeshPhysicalMaterial({ color: COLORS.gold, metalness: 1, roughness: 0.28, clearcoat: 0.6, clearcoatRoughness: 0.2 });
    const body = new THREE.MeshPhysicalMaterial({ color: dark ? 0x2a2629 : COLORS.charcoal, metalness: 0.35, roughness: 0.35, clearcoat: 1, clearcoatRoughness: 0.12 });

    // Profile of a classic mabkhara (x = radius, y = height), turned on a lathe.
    const baseProfile = [
        [0, 0], [1.05, 0], [1.1, 0.08], [1.0, 0.16], [0.62, 0.3], [0.5, 0.55], [0.56, 0.7],
        [0.92, 0.82], [1.02, 0.95], [1.0, 1.05], [0, 1.05],
    ].map(([x, y]) => new THREE.Vector2(x, y));
    const base = new THREE.Mesh(new THREE.LatheGeometry(baseProfile, 96), body);
    group.add(base);

    const rimProfile = [[0.98, 1.02], [1.06, 1.06], [1.06, 1.12], [0.98, 1.14]].map(([x, y]) => new THREE.Vector2(x, y));
    group.add(new THREE.Mesh(new THREE.LatheGeometry(rimProfile, 96), gold));

    const domeProfile = [];
    for (let i = 0; i <= 24; i++) {
        const t = i / 24;
        domeProfile.push(new THREE.Vector2(Math.cos(t * Math.PI / 2) * 0.92 * (1 - t * 0.15), 1.14 + Math.sin(t * Math.PI / 2) * 0.95));
    }
    const dome = new THREE.Mesh(new THREE.LatheGeometry(domeProfile, 96), new THREE.MeshPhysicalMaterial({
        color: COLORS.gold, metalness: 1, roughness: 0.32, side: THREE.DoubleSide,
    }));
    group.add(dome);

    // Pierced pattern: small glowing windows around the dome.
    const emberMat = new THREE.MeshBasicMaterial({ color: 0xffa25a });
    const windowGeo = new THREE.CircleGeometry(0.07, 16);
    for (let ring = 0; ring < 2; ring++) {
        const count = ring ? 10 : 14;
        const phi = ring ? 0.95 : 0.45;
        for (let i = 0; i < count; i++) {
            const theta = (i / count) * Math.PI * 2 + ring * 0.2;
            const r = Math.cos(phi) * 0.92 * (1 - (phi / (Math.PI / 2)) * 0.15) + 0.005;
            const y = 1.14 + Math.sin(phi) * 0.95;
            const m = new THREE.Mesh(windowGeo, emberMat);
            m.position.set(Math.sin(theta) * r, y, Math.cos(theta) * r);
            m.lookAt(m.position.x * 2, y + Math.sin(phi) * 0.4, m.position.z * 2);
            group.add(m);
        }
    }

    const finial = new THREE.Group();
    finial.position.y = 2.08;
    finial.add(new THREE.Mesh(new THREE.SphereGeometry(0.12, 32, 16), gold));
    const crescent = new THREE.Mesh(new THREE.TorusGeometry(0.17, 0.035, 16, 48, Math.PI * 1.45), gold);
    crescent.position.y = 0.32;
    crescent.rotation.z = Math.PI * 0.27;
    finial.add(crescent);
    const stem = new THREE.Mesh(new THREE.CylinderGeometry(0.025, 0.04, 0.2, 16), gold);
    stem.position.y = 0.16;
    finial.add(stem);
    group.add(finial);

    // Warm light inside + key/rim lights.
    const glow = new THREE.PointLight(0xff8a3d, 6, 4, 2);
    glow.position.set(0, 1.4, 0);
    group.add(glow);
    scene.add(new THREE.HemisphereLight(0xfff4e6, dark ? 0x1f1d20 : 0xe9dfcf, dark ? 0.6 : 1.1));
    const key = new THREE.DirectionalLight(0xffffff, 2.2);
    key.position.set(4, 6, 5);
    scene.add(key);
    const rim = new THREE.DirectionalLight(COLORS.terracotta, 2.5);
    rim.position.set(-5, 3, -4);
    scene.add(rim);

    // Soft ground shadow.
    const shadow = new THREE.Mesh(
        new THREE.CircleGeometry(1.8, 48),
        new THREE.MeshBasicMaterial({ map: softDotTexture(), color: 0x000000, transparent: true, opacity: dark ? 0.5 : 0.22, depthWrite: false }),
    );
    shadow.rotation.x = -Math.PI / 2;
    shadow.position.y = 0.001;
    group.add(shadow);

    // Smoke: particles rise from the finial, sway and fade (life computed on the GPU).
    const count = 160;
    const seeds = new Float32Array(count);
    const positions = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) seeds[i] = Math.random();
    const smokeGeo = new THREE.BufferGeometry();
    smokeGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    smokeGeo.setAttribute('seed', new THREE.BufferAttribute(seeds, 1));

    const smokeMat = new THREE.ShaderMaterial({
        transparent: true,
        depthWrite: false,
        blending: dark ? THREE.AdditiveBlending : THREE.NormalBlending,
        uniforms: {
            uTime: { value: 0 },
            uMap: { value: softDotTexture() },
            uColor: { value: new THREE.Color(dark ? 0xf1e4d2 : 0xb8ae9c) },
            uScale: { value: window.innerHeight / 2 },
        },
        vertexShader: /* glsl */ `
            attribute float seed;
            uniform float uTime;
            uniform float uScale;
            varying float vAlpha;
            void main() {
                float life = fract(uTime * (0.09 + seed * 0.05) + seed);
                vec3 p = vec3(0.0, 2.45, 0.0);
                p.y += life * 3.4;
                float sway = sin(life * 6.0 + seed * 12.0 + uTime * 0.6) * (0.15 + life * 0.7);
                p.x += sway;
                p.z += cos(life * 5.0 + seed * 9.0) * life * 0.35;
                vAlpha = smoothstep(0.0, 0.12, life) * (1.0 - smoothstep(0.55, 1.0, life)) * 0.55;
                vec4 mv = modelViewMatrix * vec4(p, 1.0);
                gl_PointSize = (0.25 + life * 1.6) * uScale / -mv.z;
                gl_Position = projectionMatrix * mv;
            }
        `,
        fragmentShader: /* glsl */ `
            uniform sampler2D uMap;
            uniform vec3 uColor;
            varying float vAlpha;
            void main() {
                vec4 t = texture2D(uMap, gl_PointCoord);
                gl_FragColor = vec4(uColor, t.a * vAlpha);
            }
        `,
    });
    const smoke = new THREE.Points(smokeGeo, smokeMat);
    smoke.frustumCulled = false;
    group.add(smoke);

    // Gold dust orbiting the mabkhara.
    const dustCount = 70;
    const dustPos = new Float32Array(dustCount * 3);
    for (let i = 0; i < dustCount; i++) {
        const a = Math.random() * Math.PI * 2;
        const r = 1.6 + Math.random() * 1.6;
        dustPos.set([Math.cos(a) * r, Math.random() * 3.6, Math.sin(a) * r], i * 3);
    }
    const dustGeo = new THREE.BufferGeometry();
    dustGeo.setAttribute('position', new THREE.BufferAttribute(dustPos, 3));
    const dust = new THREE.Points(dustGeo, new THREE.PointsMaterial({
        size: 0.06, map: softDotTexture(), color: COLORS.gold, transparent: true, opacity: 0.85, depthWrite: false,
    }));
    scene.add(dust);

    group.position.y = -0.2;

    return (t, pointer) => {
        smokeMat.uniforms.uTime.value = t;
        group.rotation.y = t * 0.18 + pointer.x * 0.35;
        group.rotation.x = pointer.y * 0.08;
        group.position.y = -0.2 + Math.sin(t * 0.8) * 0.05;
        glow.intensity = 5 + Math.sin(t * 7) * 0.6 + Math.sin(t * 3.1) * 0.8;
        emberMat.color.setHSL(0.07, 1, 0.6 + Math.sin(t * 5) * 0.05);
        dust.rotation.y = -t * 0.05;
    };
}

/* ------------------------------------------------------------------ */
/* Silk: a draped cloth surface moved by layered waves                 */
/* ------------------------------------------------------------------ */
function buildSilk({ scene, camera }, dark) {
    camera.position.set(0, 0, 6);

    const geo = new THREE.PlaneGeometry(9, 6, 160, 110);
    const base = geo.attributes.position.array.slice();
    const mat = new THREE.MeshPhysicalMaterial({
        color: dark ? 0x2c2729 : 0x1f1d20,
        roughness: 0.38,
        metalness: 0.1,
        sheen: 1,
        sheenRoughness: 0.35,
        sheenColor: new THREE.Color(COLORS.gold),
        clearcoat: 0.3,
        side: THREE.DoubleSide,
    });
    const cloth = new THREE.Mesh(geo, mat);
    cloth.rotation.set(-0.35, 0.25, -0.12);
    scene.add(cloth);

    scene.add(new THREE.AmbientLight(0xffffff, dark ? 0.25 : 0.5));
    const key = new THREE.DirectionalLight(0xfff1e0, 3);
    key.position.set(3, 4, 5);
    scene.add(key);
    const warm = new THREE.PointLight(COLORS.terracotta, 30, 12);
    warm.position.set(-3, -1, 3);
    scene.add(warm);
    const goldLight = new THREE.PointLight(COLORS.gold, 25, 12);
    goldLight.position.set(3, 2, 2);
    scene.add(goldLight);

    const pos = geo.attributes.position;

    return (t, pointer) => {
        for (let i = 0; i < pos.count; i++) {
            const x = base[i * 3];
            const y = base[i * 3 + 1];
            const z = Math.sin(x * 0.9 + t * 0.7) * 0.35
                + Math.sin(y * 1.4 + t * 0.9 + x * 0.3) * 0.22
                + Math.sin((x + y) * 2.1 - t * 1.2) * 0.06;
            pos.setZ(i, z);
        }
        pos.needsUpdate = true;
        geo.computeVertexNormals();
        cloth.rotation.y = 0.25 + pointer.x * 0.15;
        cloth.rotation.x = -0.35 + pointer.y * 0.1;
        warm.position.x = -3 + Math.sin(t * 0.4) * 1.5;
    };
}

/* ------------------------------------------------------------------ */
/* Stars: extruded eight-point stars floating in space                 */
/* ------------------------------------------------------------------ */
function buildStars({ scene, camera }, dark) {
    camera.position.set(0, 0, 9);

    const shape = new THREE.Shape();
    const points = 16;
    for (let i = 0; i <= points; i++) {
        const a = (i / points) * Math.PI * 2;
        const r = i % 2 === 0 ? 1 : 0.62;
        const x = Math.cos(a) * r;
        const y = Math.sin(a) * r;
        i === 0 ? shape.moveTo(x, y) : shape.lineTo(x, y);
    }
    const geo = new THREE.ExtrudeGeometry(shape, { depth: 0.18, bevelEnabled: true, bevelSize: 0.05, bevelThickness: 0.05, bevelSegments: 3 });
    geo.center();

    const materials = [
        new THREE.MeshPhysicalMaterial({ color: COLORS.gold, metalness: 1, roughness: 0.25 }),
        new THREE.MeshPhysicalMaterial({ color: COLORS.terracotta, metalness: 0.2, roughness: 0.35, clearcoat: 1 }),
        new THREE.MeshPhysicalMaterial({ color: dark ? 0xf4eee4 : COLORS.charcoal, metalness: 0.3, roughness: 0.3, clearcoat: 1 }),
    ];

    const stars = [];
    for (let i = 0; i < 14; i++) {
        const mesh = new THREE.Mesh(geo, materials[i % materials.length]);
        const s = 0.25 + Math.random() * 0.55;
        mesh.scale.setScalar(s);
        mesh.position.set((Math.random() - 0.5) * 11, (Math.random() - 0.5) * 6, (Math.random() - 0.5) * 4);
        mesh.userData = { speed: 0.2 + Math.random() * 0.5, phase: Math.random() * 10, baseY: mesh.position.y };
        scene.add(mesh);
        stars.push(mesh);
    }

    scene.add(new THREE.AmbientLight(0xffffff, 0.6));
    const key = new THREE.DirectionalLight(0xffffff, 2.5);
    key.position.set(3, 5, 6);
    scene.add(key);

    return (t, pointer) => {
        stars.forEach((m) => {
            const { speed, phase, baseY } = m.userData;
            m.rotation.x = t * speed * 0.6 + phase;
            m.rotation.y = t * speed + phase;
            m.position.y = baseY + Math.sin(t * speed + phase) * 0.35;
        });
        camera.position.x = pointer.x * 0.8;
        camera.position.y = pointer.y * 0.5;
        camera.lookAt(0, 0, 0);
    };
}

const BUILDERS = { mabkhara: buildMabkhara, silk: buildSilk, stars: buildStars };

export function mountScene(container) {
    if (container.dataset.sceneMounted || !supportsWebGL()) return;
    container.dataset.sceneMounted = '1';

    const build = BUILDERS[container.dataset['3dScene']] || buildStars;
    const dark = container.dataset['3dTheme'] === 'dark';
    const stage = createStage(container);
    const update = build(stage, dark);
    const { renderer, scene, camera } = stage;

    const pointer = { x: 0, y: 0 };
    const target = { x: 0, y: 0 };

    const resize = () => {
        const { width, height } = container.getBoundingClientRect();
        if (!width || !height) return;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
    };
    resize();
    new ResizeObserver(resize).observe(container);

    const clock = new THREE.Clock();
    let visible = true;
    let running = false;

    const frame = () => {
        if (!visible || document.hidden) {
            running = false;
            return;
        }
        pointer.x += (target.x - pointer.x) * 0.05;
        pointer.y += (target.y - pointer.y) * 0.05;
        update(clock.getElapsedTime(), pointer);
        renderer.render(scene, camera);
        requestAnimationFrame(frame);
    };

    const start = () => {
        if (running || reduceMotion) return;
        running = true;
        requestAnimationFrame(frame);
    };

    if (reduceMotion) {
        update(2.5, pointer);
        renderer.render(scene, camera);
    } else {
        window.addEventListener('pointermove', (e) => {
            target.x = (e.clientX / window.innerWidth) * 2 - 1;
            target.y = -((e.clientY / window.innerHeight) * 2 - 1);
        }, { passive: true });

        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            if (visible) start();
        }).observe(container);

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) start();
        });
        start();
    }

    requestAnimationFrame(() => container.classList.add('is-ready'));
}
