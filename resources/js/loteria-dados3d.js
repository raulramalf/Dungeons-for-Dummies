/* Dados 3D de la fila central de la tragaperras (three.js, se carga solo en esta página).
   Un único lienzo sobre los rodillos; cada dado se coloca en el centro de su rodillo. */
import {
    AmbientLight,
    BoxGeometry,
    BufferAttribute,
    BufferGeometry,
    Color,
    DirectionalLight,
    DodecahedronGeometry,
    EdgesGeometry,
    Group,
    IcosahedronGeometry,
    LineBasicMaterial,
    LineSegments,
    Mesh,
    MeshStandardMaterial,
    OctahedronGeometry,
    OrthographicCamera,
    Scene,
    TetrahedronGeometry,
    WebGLRenderer,
} from "three";

/** Color de un token CSS del tema, ya resuelto (admite color-mix). */
function colorToken(valor) {
    const sonda = document.createElement("span");
    sonda.style.color = valor;
    document.body.append(sonda);
    const c = getComputedStyle(sonda).color;
    sonda.remove();
    const m = c.match(/[\d.]+/g)?.map(Number) ?? [200, 200, 200];
    // color-mix devuelve "color(srgb r g b)" con valores 0-1
    const rgb = c.startsWith("color(") ? m.slice(0, 3).map((v) => v * 255) : m.slice(0, 3);
    return new Color(rgb[0] / 255, rgb[1] / 255, rgb[2] / 255);
}

/** d10: trapezoedro pentagonal (10 caras en cometa). */
function geometriaD10() {
    const h = 0.12;
    const arriba = [0, 1, 0];
    const abajo = [0, -1, 0];
    const anillo = (k, y, desfase) => {
        const a = ((k * 72 + desfase) * Math.PI) / 180;
        return [Math.cos(a), y, Math.sin(a)];
    };
    const tri = [];
    for (let k = 0; k < 5; k++) {
        const u = anillo(k, h, 0);
        const u2 = anillo(k + 1, h, 0);
        const l = anillo(k, -h, 36);
        const l2 = anillo(k - 1, -h, 36);
        tri.push(arriba, u2, l, arriba, l, u); // cara de arriba (dos triángulos)
        tri.push(abajo, l2, u, abajo, u, l); // cara de abajo
    }
    const g = new BufferGeometry();
    g.setAttribute("position", new BufferAttribute(new Float32Array(tri.flat()), 3));
    g.computeVertexNormals();
    return g;
}

const GEOMETRIAS = {
    d4: () => new TetrahedronGeometry(1.05),
    d6: () => new BoxGeometry(1.15, 1.15, 1.15),
    d8: () => new OctahedronGeometry(1),
    d10: geometriaD10,
    d12: () => new DodecahedronGeometry(0.95),
    d20: () => new IcosahedronGeometry(1),
};

/** Tokens del tema para cada dado (iguales que los del CSS). */
const COLORES = {
    d4: "var(--c-verde-claro)",
    d6: "var(--c-naranja)",
    d8: "var(--c-arcano-claro)",
    d10: "color-mix(in srgb, var(--c-arcano-claro) 50%, #8a4fd0)",
    d12: "var(--c-rojo)",
    d20: "var(--c-oro)",
};

export function crearDados3d(canvas, rodillos) {
    let renderer;
    try {
        renderer = new WebGLRenderer({ canvas, alpha: true, antialias: true });
    } catch {
        return null; // sin WebGL: se quedan los dados planos
    }
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    const escena = new Scene();
    const camara = new OrthographicCamera(-1, 1, 1, -1, -100, 100);
    camara.position.z = 10;
    escena.add(new AmbientLight(0xffffff, 0.85));
    const luz = new DirectionalLight(0xffffff, 1.6);
    luz.position.set(-3, 4, 6);
    escena.add(luz);

    const reducir = window.matchMedia("(prefers-reduced-motion: reduce)");
    const materiales = {};
    const geos = {};
    for (const [d, crear] of Object.entries(GEOMETRIAS)) {
        geos[d] = crear();
        materiales[d] = new MeshStandardMaterial({ color: colorToken(COLORES[d]), flatShading: true, metalness: 0.25, roughness: 0.4 });
    }
    const borde = new LineBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.45 });

    const dados = rodillos.map(() => {
        const g = new Group();
        g.visible = false;
        escena.add(g);
        return { grupo: g, tipo: null, inicio: 0, desde: null, giroY: 0 };
    });

    const colocar = () => {
        const caja = canvas.getBoundingClientRect();
        renderer.setSize(caja.width, caja.height, false);
        camara.left = 0;
        camara.right = caja.width;
        camara.top = 0;
        camara.bottom = -caja.height;
        camara.updateProjectionMatrix();
        rodillos.forEach((r, i) => {
            const rc = r.getBoundingClientRect();
            const s = rc.height / 3;
            dados[i].grupo.position.set(rc.left - caja.left + rc.width / 2, -(rc.top - caja.top + rc.height / 2), 0);
            dados[i].grupo.scale.setScalar(s * 0.42);
        });
    };

    let frame = 0;
    let ultimo = 0;
    const animar = (t) => {
        frame = requestAnimationFrame(animar);
        const dt = Math.min(0.05, (t - (ultimo || t)) / 1000);
        ultimo = t;
        for (const d of dados) {
            if (!d.grupo.visible) continue;
            const p = Math.min(1, (t - d.inicio) / 900);
            if (d.desde && p < 1) {
                // Cae rodando y se asienta (rebote suave al final)
                const e = 1 - Math.pow(1 - p, 3);
                d.grupo.rotation.x = d.desde.x * (1 - e) - 0.35;
                d.grupo.rotation.z = d.desde.z * (1 - e) + 0.12;
                d.giroY = d.desde.y * (1 - e);
                const salto = Math.sin(p * Math.PI) * (1 - p) * 0.25;
                d.grupo.scale.setScalar(d.base * (1 + salto));
            } else {
                d.desde = null;
                d.giroY += dt * 0.6; // giro lento en reposo
                d.grupo.scale.setScalar(d.base);
            }
            d.grupo.rotation.y = d.giroY;
        }
        renderer.render(escena, camara);
    };
    const arrancar = () => {
        cancelAnimationFrame(frame);
        if (reducir.matches || document.hidden) {
            renderer.render(escena, camara);
            return;
        }
        ultimo = 0;
        frame = requestAnimationFrame(animar);
    };

    const api = {
        /** Pone el dado `tipo` en el rodillo `i`; con `caer` hace la animación de llegada. */
        mostrar(i, tipo, caer = true) {
            const d = dados[i];
            if (d.tipo !== tipo) {
                d.grupo.clear();
                d.grupo.add(new Mesh(geos[tipo], materiales[tipo]));
                d.grupo.add(new LineSegments(new EdgesGeometry(geos[tipo], 20), borde));
                d.tipo = tipo;
            }
            colocar();
            d.base = d.grupo.scale.x;
            d.grupo.visible = true;
            d.inicio = performance.now();
            d.desde = caer && !reducir.matches ? { x: 6 + Math.random() * 4, y: 4 + Math.random() * 3, z: 3 * (Math.random() - 0.5) } : null;
            if (!d.desde) {
                d.grupo.rotation.set(-0.35, 0.5, 0.12);
                d.giroY = 0.5;
            }
            if (reducir.matches) renderer.render(escena, camara);
        },
        ocultar(i) {
            dados[i].grupo.visible = false;
            if (reducir.matches) renderer.render(escena, camara);
        },
    };

    window.addEventListener("resize", () => {
        colocar();
        dados.forEach((d) => d.grupo.visible && (d.base = d.grupo.scale.x));
        renderer.render(escena, camara);
    });
    document.addEventListener("visibilitychange", arrancar);
    reducir.addEventListener?.("change", arrancar);
    colocar();
    arrancar();
    return api;
}
