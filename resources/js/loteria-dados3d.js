/* =====================================================================
   DADOS 3D de la tragaperras (three.js, solo se descarga en esta página).
   - Cada dado tiene sus caras numeradas (el d6 con puntos) en un atlas.
   - Al pararse un rodillo, el dado «sale» del tambor dando vueltas,
     rebota y se asienta mostrando su cara más alta hacia el jugador.
   - Al dar premio, los dados ganadores saltan y brillan con el color
     de la rareza. En reposo flotan y se balancean un poco.
   ===================================================================== */
import {
    ACESFilmicToneMapping,
    AdditiveBlending,
    AmbientLight,
    BoxGeometry,
    BufferAttribute,
    BufferGeometry,
    CanvasTexture,
    Color,
    DirectionalLight,
    DodecahedronGeometry,
    EdgesGeometry,
    Group,
    IcosahedronGeometry,
    LineBasicMaterial,
    LineSegments,
    Matrix4,
    Mesh,
    MeshBasicMaterial,
    MeshPhysicalMaterial,
    OctahedronGeometry,
    OrthographicCamera,
    PMREMGenerator,
    PointLight,
    Quaternion,
    RingGeometry,
    Scene,
    sRGBEncoding,
    TetrahedronGeometry,
    Vector3,
    WebGLRenderer,
} from "three";
import { RoomEnvironment } from "three/examples/jsm/environments/RoomEnvironment.js";

/* ---------- Colores del tema ---------- */
function rgbDe(valor) {
    const sonda = document.createElement("span");
    sonda.style.color = valor;
    document.body.append(sonda);
    const c = getComputedStyle(sonda).color;
    sonda.remove();
    const m = c.match(/[\d.]+/g)?.map(Number) ?? [200, 200, 200];
    // color-mix() se resuelve como "color(srgb r g b)" con valores de 0 a 1
    return c.startsWith("color(") ? m.slice(0, 3).map((v) => Math.round(v * 255)) : m.slice(0, 3);
}
const css = ([r, g, b], a = 1) => `rgba(${r},${g},${b},${a})`;
const mezcla = (a, b, t) => a.map((v, i) => Math.round(v + (b[i] - v) * t));
const luminancia = ([r, g, b]) => (0.2126 * r + 0.7152 * g + 0.0722 * b) / 255;

/** Tokens del tema para cada dado (los mismos que usa el CSS de los dados planos). */
const COLORES = {
    d4: "var(--c-verde-claro)",
    d6: "var(--c-naranja)",
    d8: "var(--c-arcano-claro)",
    d10: "color-mix(in srgb, var(--c-arcano-claro) 50%, #8a4fd0)",
    d12: "var(--c-rojo)",
    d20: "var(--c-oro)",
};

/* ---------- Geometrías ---------- */
/** d10: trapezoedro pentagonal con cometas planas (altura del anillo exacta). */
function geometriaD10() {
    const c36 = Math.cos(Math.PI / 5);
    const h = (1 - c36) / (1 + c36);
    const punto = (k, y, desfase) => {
        const a = ((k * 72 + desfase) * Math.PI) / 180;
        return [Math.cos(a), y, Math.sin(a)];
    };
    const tri = [];
    for (let k = 0; k < 5; k++) {
        tri.push([0, 1, 0], punto(k + 1, h, 0), punto(k, -h, 36), [0, 1, 0], punto(k, -h, 36), punto(k, h, 0));
        tri.push([0, -1, 0], punto(k - 1, -h, 36), punto(k, h, 0), [0, -1, 0], punto(k, h, 0), punto(k, -h, 36));
    }
    const g = new BufferGeometry();
    g.setAttribute("position", new BufferAttribute(new Float32Array(tri.flat()), 3));
    g.scale(1, 0.92, 1);
    return g;
}

const GEOMETRIAS = {
    d4: () => new TetrahedronGeometry(1.15),
    d6: () => new BoxGeometry(1.2, 1.2, 1.2),
    d8: () => new OctahedronGeometry(1.05),
    d10: geometriaD10,
    d12: () => new DodecahedronGeometry(1),
    d20: () => new IcosahedronGeometry(1.05),
};

/**
 * Agrupa los triángulos en caras planas, arregla el sentido de giro y calcula para
 * cada cara su base (u, v, n) y sus coordenadas UV dentro de una celda del atlas.
 */
function prepararCaras(geometria) {
    const g = geometria.index ? geometria.toNonIndexed() : geometria;
    const pos = g.getAttribute("position");
    const n = pos.count / 3;
    const v = (i) => new Vector3().fromBufferAttribute(pos, i);
    const caras = [];
    const triCara = [];
    for (let t = 0; t < n; t++) {
        let [a, b, c] = [v(t * 3), v(t * 3 + 1), v(t * 3 + 2)];
        let normal = new Vector3().subVectors(b, a).cross(new Vector3().subVectors(c, a)).normalize();
        const centro = new Vector3().add(a).add(b).add(c).divideScalar(3);
        if (normal.dot(centro) < 0) {
            // Triángulo al revés: se le da la vuelta para que mire hacia fuera
            pos.setXYZ(t * 3 + 1, c.x, c.y, c.z);
            pos.setXYZ(t * 3 + 2, b.x, b.y, b.z);
            [b, c] = [c, b];
            normal.negate();
        }
        let cara = caras.find((f) => f.n.dot(normal) > 0.999);
        if (!cara) {
            cara = { n: normal, puntos: [] };
            caras.push(cara);
        }
        cara.puntos.push(a, b, c);
        triCara.push(caras.indexOf(cara));
    }
    for (const cara of caras) {
        const unicos = [];
        for (const p of cara.puntos) if (!unicos.some((q) => q.distanceTo(p) < 1e-4)) unicos.push(p);
        cara.centro = unicos.reduce((s, p) => s.add(p), new Vector3()).divideScalar(unicos.length);
        cara.radio = Math.max(...unicos.map((p) => p.distanceTo(cara.centro)));
        // «Arriba» de la cara: hacia su primer vértice (en triángulos, la punta)
        let arriba = unicos[0].clone().sub(cara.centro);
        if (unicos.length === 4) {
            // Cuadrados (d6): «arriba» hacia un lado, no hacia una esquina
            arriba = [new Vector3(0, 1, 0), new Vector3(0, 0, 1), new Vector3(1, 0, 0)]
                .map((e) => e.sub(cara.n.clone().multiplyScalar(e.dot(cara.n))))
                .sort((a, b) => b.length() - a.length())[0];
        }
        cara.v = arriba.sub(cara.n.clone().multiplyScalar(arriba.dot(cara.n))).normalize();
        cara.u = new Vector3().crossVectors(cara.v, cara.n).normalize();
    }
    // Celdas del atlas
    const columnas = Math.ceil(Math.sqrt(caras.length));
    const filas = Math.ceil(caras.length / columnas);
    const uv = new Float32Array(pos.count * 2);
    for (let t = 0; t < n; t++) {
        const k = triCara[t];
        const cara = caras[k];
        const cx = k % columnas;
        const cy = Math.floor(k / columnas);
        for (let j = 0; j < 3; j++) {
            const p = v(t * 3 + j).sub(cara.centro);
            const s = 0.5 + p.dot(cara.u) / (2 * cara.radio) * 0.96;
            const r = 0.5 + p.dot(cara.v) / (2 * cara.radio) * 0.96;
            uv[(t * 3 + j) * 2] = (cx + s) / columnas;
            uv[(t * 3 + j) * 2 + 1] = 1 - (cy + 1 - r) / filas;
        }
    }
    g.setAttribute("uv", new BufferAttribute(uv, 2));
    g.computeVertexNormals();
    return { geometria: g, caras, columnas, filas };
}

/** Atlas con el color del dado y el número (o los puntos del d6) de cada cara. */
function crearAtlas(tipo, caras, columnas, filas, base, numero) {
    const celda = 256;
    const lienzo = document.createElement("canvas");
    lienzo.width = columnas * celda;
    lienzo.height = filas * celda;
    const ctx = lienzo.getContext("2d");
    const oscuro = mezcla(base, [0, 0, 0], 0.45);
    const claro = mezcla(base, [255, 255, 255], 0.12);
    caras.forEach((cara, k) => {
        const x = (k % columnas) * celda;
        const y = Math.floor(k / columnas) * celda;
        // Fondo con un leve degradado, como resina pulida
        const grad = ctx.createRadialGradient(x + celda * 0.38, y + celda * 0.32, celda * 0.05, x + celda / 2, y + celda / 2, celda * 0.7);
        grad.addColorStop(0, css(claro));
        grad.addColorStop(0.55, css(base));
        grad.addColorStop(1, css(oscuro));
        ctx.fillStyle = grad;
        ctx.fillRect(x, y, celda, celda);
        // Vetas sutiles
        ctx.strokeStyle = css(mezcla(base, [255, 255, 255], 0.4), 0.08);
        ctx.lineWidth = 3;
        for (let i = 0; i < 3; i++) {
            ctx.beginPath();
            ctx.moveTo(x, y + celda * (0.25 + i * 0.25) + Math.sin(k + i) * 20);
            ctx.bezierCurveTo(x + celda * 0.3, y + celda * (0.1 + i * 0.3), x + celda * 0.7, y + celda * (0.4 + i * 0.2), x + celda, y + celda * (0.2 + i * 0.3));
            ctx.stroke();
        }
        const cx = x + celda / 2;
        // En los triángulos el centro de la celda es el centroide: el número va algo más abajo del centro visual
        const cy = y + celda / 2 + (["d4", "d8", "d20"].includes(tipo) ? celda * 0.06 : 0);
        const halo = luminancia(numero) > 0.5 ? [0, 0, 0] : [255, 255, 255];
        if (tipo === "d6") {
            const PUNTOS = { 1: [[0, 0]], 2: [[-1, -1], [1, 1]], 3: [[-1, -1], [0, 0], [1, 1]], 4: [[-1, -1], [1, -1], [-1, 1], [1, 1]], 5: [[-1, -1], [1, -1], [0, 0], [-1, 1], [1, 1]], 6: [[-1, -1], [1, -1], [-1, 0], [1, 0], [-1, 1], [1, 1]] };
            for (const [px, py] of PUNTOS[k + 1]) {
                ctx.beginPath();
                ctx.arc(cx + px * celda * 0.22, cy + py * celda * 0.22, celda * 0.075, 0, Math.PI * 2);
                ctx.fillStyle = css(numero);
                ctx.shadowColor = css(halo, 0.6);
                ctx.shadowBlur = 6;
                ctx.fill();
            }
            ctx.shadowBlur = 0;
            return;
        }
        const texto = String(k + 1);
        const tam = celda * (caras.length > 12 ? 0.3 : caras.length > 8 ? 0.36 : 0.42) * (texto.length > 1 ? 0.92 : 1);
        ctx.font = `900 ${Math.round(tam)}px "Cinzel", "Georgia", serif`;
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.lineJoin = "round";
        ctx.lineWidth = tam * 0.12;
        ctx.strokeStyle = css(halo, 0.55);
        ctx.strokeText(texto, cx, cy);
        ctx.fillStyle = css(numero);
        ctx.shadowColor = css(halo, 0.5);
        ctx.shadowBlur = 8;
        ctx.fillText(texto, cx, cy);
        ctx.shadowBlur = 0;
        if (texto === "6" || texto === "9") ctx.fillRect(cx - tam * 0.22, cy + tam * 0.42, tam * 0.44, tam * 0.06); // 6 y 9 subrayados
    });
    const textura = new CanvasTexture(lienzo);
    textura.encoding = sRGBEncoding;
    textura.anisotropy = 4;
    return textura;
}

/** Cuaternión que deja la cara `cara` mirando a cámara con su número derecho. */
function orientacionDe(cara) {
    const m = new Matrix4().makeBasis(cara.u, cara.v, cara.n).transpose();
    return new Quaternion().setFromRotationMatrix(m);
}

/* ---------- Curvas de animación ---------- */
const sale = (t) => 1 - Math.pow(1 - t, 3);
function rebote(t) {
    // Muelle amortiguado: pasa de 0 a 1 con un par de rebotes
    return 1 - Math.cos(t * Math.PI * 2.5) * Math.exp(-t * 6);
}

export function crearDados3d(lienzo, rodillos) {
    let renderer;
    try {
        renderer = new WebGLRenderer({ canvas: lienzo, alpha: true, antialias: true });
    } catch {
        return null; // sin WebGL se quedan los dados planos
    }
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.outputEncoding = sRGBEncoding;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 0.9;
    const escena = new Scene();
    const pmrem = new PMREMGenerator(renderer);
    escena.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    const camara = new OrthographicCamera(-1, 1, 1, -1, -500, 500);
    camara.position.z = 100;
    escena.add(new AmbientLight(0xffffff, 0));
    const clave = new DirectionalLight(0xfff1dc, 0.7);
    clave.position.set(-2, 3, 5);
    escena.add(clave);
    const contra = new PointLight(0xffffff, 0, 0, 2);
    contra.position.set(0, 0, 60);
    escena.add(contra);

    const reducir = window.matchMedia("(prefers-reduced-motion: reduce)");
    const numero = rgbDe("var(--c-oro-claro)");
    const modelos = {};
    for (const [tipo, crear] of Object.entries(GEOMETRIAS)) {
        const { geometria, caras, columnas, filas } = prepararCaras(crear());
        const base = rgbDe(COLORES[tipo]);
        // Número claro sobre dados oscuros y oscuro sobre los claros (el d20 es dorado)
        const tinta = luminancia(base) > 0.55 ? mezcla(base, [20, 10, 0], 0.85) : tipo === "d20" ? [255, 248, 230] : numero;
        const material = new MeshPhysicalMaterial({
            map: crearAtlas(tipo, caras, columnas, filas, base, tinta),
            roughness: 0.45,
            metalness: 0.05,
            clearcoat: 0.6,
            clearcoatRoughness: 0.12,
            envMapIntensity: 0.35,
            emissive: new Color(0x000000),
        });
        // La cara más alta (la última del atlas) es la que se enseña al pararse
        const arriba = caras.length - 1;
        modelos[tipo] = { geometria, material, aristas: new EdgesGeometry(geometria, 15), objetivo: orientacionDe(caras[arriba]) };
    }
    const lineas = new LineBasicMaterial({ color: new Color(`rgb(${numero.join(",")})`), transparent: true, opacity: 0.35 });

    const dados = rodillos.map(() => {
        const grupo = new Group();
        const pivote = new Group(); // giros de la animación, sin tocar la posición
        grupo.add(pivote);
        // Onda de luz que se expande al salir el dado
        const onda = new Mesh(new RingGeometry(0.9, 1.05, 48), new MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0, blending: AdditiveBlending, depthWrite: false }));
        onda.position.z = -40;
        grupo.add(onda);
        grupo.visible = false;
        escena.add(grupo);
        return { grupo, pivote, onda, tipo: null, malla: null, inicio: 0, desde: null, eje: new Vector3(), vueltas: 0, fiesta: 0, ondaF: 1, base: 1, centro: new Vector3(), fase: Math.random() * 6 };
    });

    const colocar = () => {
        const caja = lienzo.getBoundingClientRect();
        renderer.setSize(caja.width, caja.height, false);
        Object.assign(camara, { left: 0, right: caja.width, top: 0, bottom: -caja.height });
        camara.updateProjectionMatrix();
        rodillos.forEach((r, i) => {
            const rc = r.getBoundingClientRect();
            const d = dados[i];
            d.centro.set(rc.left - caja.left + rc.width / 2, -(rc.top - caja.top + rc.height / 2), 0);
            d.base = Math.min(rc.width * 0.34, (rc.height / 3) * 0.5);
            d.alto = rc.height;
        });
    };

    let frame = 0;
    let ultimo = 0;
    const q = new Quaternion();
    const giro = new Quaternion();
    const pintar = (ahora) => {
        for (const d of dados) {
            if (!d.grupo.visible) continue;
            const t = Math.min(1, (ahora - d.inicio) / 1100);
            let escala = 1;
            let y = 0;
            if (d.desde && t < 1) {
                // Sale del tambor hacia arriba dando vueltas y cae a su sitio rebotando
                const e = sale(t);
                d.vueltas = (1 - e) * Math.PI * 2 * 3;
                giro.setFromAxisAngle(d.eje, d.vueltas);
                q.copy(d.desde).slerp(modelos[d.tipo].objetivo, e).premultiply(giro);
                d.pivote.quaternion.copy(q);
                y = Math.sin(Math.min(1, t * 1.6) * Math.PI) * d.alto * 0.16 * (1 - t);
                escala = 0.35 + 0.65 * rebote(Math.min(1, t * 1.15));
                const o = Math.min(1, t * 2.2);
                d.onda.material.opacity = (1 - o) * 0.8;
                d.ondaF = 1 + o * 1.6;
            } else {
                d.desde = null;
                d.onda.material.opacity *= 0.9;
                // Reposo: flota y se balancea un poco, sin dejar de enseñar el número
                const s = (ahora / 1000) + d.fase;
                giro.setFromAxisAngle(new Vector3(0, 1, 0), Math.sin(s * 0.9) * 0.28);
                q.setFromAxisAngle(new Vector3(1, 0, 0), Math.sin(s * 0.7) * 0.12 - 0.08);
                d.pivote.quaternion.copy(modelos[d.tipo].objetivo).premultiply(q).premultiply(giro);
                y = Math.sin(s * 1.6) * d.base * 0.05;
            }
            if (d.fiesta) {
                // Premio: salto con giro completo y brillo del color de la rareza
                const f = Math.min(1, (ahora - d.fiesta) / 1200);
                y += Math.sin(f * Math.PI) * d.alto * 0.12;
                giro.setFromAxisAngle(new Vector3(0, 1, 0), sale(f) * Math.PI * 2);
                d.pivote.quaternion.premultiply(giro);
                escala *= 1 + Math.sin(f * Math.PI) * 0.18;
                d.malla.material.emissiveIntensity = 0.12 + Math.sin(f * Math.PI) * 0.3;
                d.ondaF = 1 + f * 2;
                d.onda.material.opacity = (1 - f) * 0.7;
                if (f >= 1) d.fiesta = 0;
            }
            d.grupo.position.set(d.centro.x, d.centro.y + y, 0);
            d.pivote.scale.setScalar(d.base * escala);
            d.onda.position.set(0, -y, -40);
            d.onda.scale.set(d.base * d.ondaF, d.base * d.ondaF, 1);
        }
        renderer.render(escena, camara);
    };
    const bucle = (ahora) => {
        frame = requestAnimationFrame(bucle);
        if (ahora - ultimo < 15) return;
        ultimo = ahora;
        pintar(ahora);
    };
    const arrancar = () => {
        cancelAnimationFrame(frame);
        if (reducir.matches || document.hidden) {
            pintar(performance.now());
            return;
        }
        frame = requestAnimationFrame(bucle);
    };

    const api = {
        /** Pone el dado `tipo` en el rodillo `i`; con `salir` hace la animación de salida. */
        mostrar(i, tipo, salir = true) {
            const d = dados[i];
            const m = modelos[tipo];
            if (d.tipo !== tipo) {
                d.pivote.clear();
                const material = m.material.clone();
                d.malla = new Mesh(m.geometria, material);
                d.pivote.add(d.malla, new LineSegments(m.aristas, lineas));
                d.tipo = tipo;
            }
            colocar();
            d.grupo.visible = true;
            d.fiesta = 0;
            d.malla.material.emissive.set(0x000000);
            d.inicio = performance.now();
            if (salir && !reducir.matches) {
                d.desde = new Quaternion().setFromEuler({ x: Math.random() * 6, y: Math.random() * 6, z: Math.random() * 6, order: "XYZ", isEuler: true });
                d.eje.set(Math.random() - 0.5, 1, Math.random() - 0.5).normalize();
                d.ondaF = 1;
            } else {
                d.desde = null;
            }
            if (reducir.matches) pintar(performance.now());
        },
        ocultar(i) {
            dados[i].grupo.visible = false;
            if (reducir.matches) pintar(performance.now());
        },
        /** Hace saltar y brillar los dados `indices` con el color CSS `color`. */
        celebrar(indices, color) {
            const c = new Color(`rgb(${rgbDe(color).join(",")})`);
            contra.color.copy(c);
            contra.intensity = 1.4;
            for (const i of indices) {
                const d = dados[i];
                if (!d?.malla) continue;
                d.malla.material.emissive.copy(c);
                d.onda.material.color.copy(c);
                d.onda.material.opacity = 0.9;
                d.ondaF = 1;
                d.fiesta = reducir.matches ? 0 : performance.now();
                if (reducir.matches) d.malla.material.emissiveIntensity = 0.35;
            }
            if (reducir.matches) pintar(performance.now());
        },
        /** Quita el brillo del premio anterior. */
        calmar() {
            contra.intensity = 0;
            for (const d of dados) if (d.malla) d.malla.material.emissive.set(0x000000);
        },
    };

    window.addEventListener("resize", () => {
        colocar();
        pintar(performance.now());
    });
    document.addEventListener("visibilitychange", arrancar);
    reducir.addEventListener?.("change", arrancar);
    colocar();
    arrancar();
    return api;
}
