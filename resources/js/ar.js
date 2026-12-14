/* ============================================================================
   REALIDAD AUMENTADA DE PERSONAJES
   Convierte la ficha en una "peana" de sobremesa (figura de cartón con retrato por
   delante y hoja de héroe por detrás) que se puede ver de tres maneras:

     1. WebXR (immersive-ar + hit-test): se ancla a una superficie real (Chrome en
        Android con ARCore). Se apunta, aparece un retículo y se toca para colocarla.
     2. Cámara + superposición: donde no hay WebXR (iPhone, resto de navegadores) se usa
        la cámara trasera como fondo y la figura se mueve con el dedo (girar / pellizcar).
     3. Visor de mesa: sin cámara (escritorio, permiso denegado, sin HTTPS) se ve la
        figura en 3D sobre un fondo oscuro.

   Se carga de forma diferida desde js/pages/personaje-ar.js: three.js no viaja con la
   página hasta que alguien pulsa «Ver en RA».

   SEGURIDAD: nombre, raza, etc. los escribe el usuario; en el canvas se dibujan con
   fillText (texto) y en el DOM con textContent, nunca como HTML.
   ============================================================================ */
import {
    AmbientLight,
    CanvasTexture,
    CylinderGeometry,
    DirectionalLight,
    DoubleSide,
    Group,
    Mesh,
    MeshBasicMaterial,
    MeshStandardMaterial,
    PerspectiveCamera,
    PlaneGeometry,
    RingGeometry,
    Scene,
    TorusGeometry,
    Vector3,
    WebGLRenderer,
    sRGBEncoding,
} from "three";

const ANCHO = 0.16; // metros: una miniatura de ~22 cm de alto
const ALTO = 0.22;
const reducirMovimiento = () => matchMedia("(prefers-reduced-motion: reduce)").matches;

function el(tag, clase, texto) {
    const e = document.createElement(tag);
    if (clase) e.className = clase;
    if (texto != null) e.textContent = texto;
    return e;
}

/* ------------------------------------------------------------------ texturas */
function rectRedondeado(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
}

function lienzoCarta() {
    const c = document.createElement("canvas");
    c.width = 512;
    c.height = Math.round((512 * ALTO) / ANCHO);
    const ctx = c.getContext("2d");
    ctx.clearRect(0, 0, c.width, c.height);
    // Fondo y marco dorado
    rectRedondeado(ctx, 6, 6, c.width - 12, c.height - 12, 34);
    const g = ctx.createLinearGradient(0, 0, 0, c.height);
    g.addColorStop(0, "#3a1019");
    g.addColorStop(1, "#16050a");
    ctx.fillStyle = g;
    ctx.fill();
    ctx.lineWidth = 10;
    ctx.strokeStyle = "#c9a227";
    ctx.stroke();
    rectRedondeado(ctx, 22, 22, c.width - 44, c.height - 44, 24);
    ctx.lineWidth = 2;
    ctx.strokeStyle = "rgba(227,194,90,.55)";
    ctx.stroke();
    return { c, ctx };
}

function textoAjustado(ctx, texto, x, y, anchoMax, tam, peso = "700") {
    let t = tam;
    do {
        ctx.font = `${peso} ${t}px "Cinzel Variable", Georgia, serif`;
        t -= 2;
    } while (ctx.measureText(texto).width > anchoMax && t > 14);
    ctx.fillText(texto, x, y, anchoMax);
}

function texturaFrente(d, img) {
    const { c, ctx } = lienzoCarta();
    const x = 36, y = 36, w = c.width - 72, h = 468;

    ctx.save();
    rectRedondeado(ctx, x, y, w, h, 18);
    ctx.clip();
    if (img && img.naturalWidth) {
        // "cover": rellena el recuadro sin deformar el retrato
        const r = Math.max(w / img.naturalWidth, h / img.naturalHeight);
        ctx.drawImage(img, x + (w - img.naturalWidth * r) / 2, y + (h - img.naturalHeight * r) / 2, img.naturalWidth * r, img.naturalHeight * r);
    } else {
        const g = ctx.createRadialGradient(x + w * 0.35, y + h * 0.25, 10, x + w / 2, y + h / 2, w);
        g.addColorStop(0, "#b30303");
        g.addColorStop(1, "#2a0409");
        ctx.fillStyle = g;
        ctx.fillRect(x, y, w, h);
        ctx.fillStyle = "#e3c25a";
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.font = '700 220px "Cinzel Variable", Georgia, serif';
        ctx.fillText((d.nombre || "?").trim().charAt(0).toUpperCase() || "?", x + w / 2, y + h / 2 + 10);
    }
    ctx.restore();

    // Placa con nombre
    ctx.textAlign = "center";
    ctx.textBaseline = "alphabetic";
    ctx.fillStyle = "#f2e9e4";
    textoAjustado(ctx, d.nombre || "Sin nombre", c.width / 2, 556, c.width - 90, 46);
    ctx.fillStyle = "#e3c25a";
    textoAjustado(ctx, d.sub || "", c.width / 2, 594, c.width - 90, 26, "600");
    ctx.fillStyle = "#b3a59d";
    ctx.font = '600 24px "Cinzel Variable", Georgia, serif';
    ctx.fillText(`NIVEL ${d.nivel ?? 1}`, c.width / 2, 636);
    return c;
}

function texturaDorso(d) {
    const { c, ctx } = lienzoCarta();
    ctx.textAlign = "center";
    ctx.fillStyle = "#e3c25a";
    ctx.font = '700 34px "Cinzel Variable", Georgia, serif';
    ctx.fillText("HOJA DE HÉROE", c.width / 2, 92);
    ctx.strokeStyle = "rgba(227,194,90,.5)";
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.moveTo(90, 112);
    ctx.lineTo(c.width - 90, 112);
    ctx.stroke();

    const caja = (et, val, x, y, w) => {
        ctx.fillStyle = "rgba(0,0,0,.35)";
        rectRedondeado(ctx, x, y, w, 96, 14);
        ctx.fill();
        ctx.fillStyle = "#b3a59d";
        ctx.font = '600 20px "Cinzel Variable", Georgia, serif';
        ctx.fillText(et, x + w / 2, y + 30);
        ctx.fillStyle = "#f2e9e4";
        ctx.font = '700 44px "Cinzel Variable", Georgia, serif';
        ctx.fillText(String(val ?? "—"), x + w / 2, y + 78);
    };
    const w3 = (c.width - 36 * 2 - 24) / 3;
    caja("PG", d.pg, 36, 136, w3);
    caja("CA", d.ca, 36 + w3 + 12, 136, w3);
    caja("VEL", d.vel ? `${d.vel}` : "—", 36 + (w3 + 12) * 2, 136, w3);

    const nombres = [["FUE", "fuerza"], ["DES", "destreza"], ["CON", "constitucion"], ["INT", "inteligencia"], ["SAB", "sabiduria"], ["CAR", "carisma"]];
    nombres.forEach(([et, k], i) => {
        const v = d.stats?.[k] ?? 10;
        const m = Math.floor((v - 10) / 2);
        caja(et, `${v}  (${m >= 0 ? "+" : "−"}${Math.abs(m)})`, 36 + (i % 2) * ((c.width - 72) / 2 + 6), 256 + Math.floor(i / 2) * 108, (c.width - 72) / 2 - 6);
    });
    ctx.fillStyle = "#8a7e77";
    ctx.font = '600 20px "Cinzel Variable", Georgia, serif';
    ctx.fillText("DUNGEONS FOR DUMMIES", c.width / 2, c.height - 44);
    return c;
}

function nuevaTextura(lienzo) {
    const t = new CanvasTexture(lienzo);
    t.encoding = sRGBEncoding;
    t.anisotropy = 4;
    return t;
}

function cargarImagen(url) {
    return new Promise((resolve) => {
        if (!url) return resolve(null);
        const img = new Image();
        // Sin CORS el lienzo quedaría "contaminado" y WebGL no podría usarlo
        if (/^https?:/i.test(url)) img.crossOrigin = "anonymous";
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = url;
    });
}

/* -------------------------------------------------------------------- figura */
function crearFigura(d, img) {
    const grupo = new Group();
    const recursos = [];
    const usar = (r) => (recursos.push(r), r);

    // Peana dorada con anillo luminoso
    const base = new Mesh(
        usar(new CylinderGeometry(0.075, 0.082, 0.014, 48)),
        usar(new MeshStandardMaterial({ color: 0x8a6a12, metalness: 0.7, roughness: 0.35 })),
    );
    base.position.y = 0.007;
    const anillo = new Mesh(
        usar(new TorusGeometry(0.078, 0.0022, 12, 64)),
        usar(new MeshBasicMaterial({ color: 0xe3c25a })),
    );
    anillo.rotation.x = Math.PI / 2;
    anillo.position.y = 0.0145;

    // Carta: frente (retrato) y dorso (hoja de héroe)
    const texF = usar(nuevaTextura(texturaFrente(d, img)));
    const texD = usar(nuevaTextura(texturaDorso(d)));
    const geo = usar(new PlaneGeometry(ANCHO, ALTO));
    const matF = usar(new MeshBasicMaterial({ map: texF, transparent: true, alphaTest: 0.05, side: DoubleSide }));
    const matD = usar(new MeshBasicMaterial({ map: texD, transparent: true, alphaTest: 0.05, side: DoubleSide }));
    const frente = new Mesh(geo, matF);
    const dorso = new Mesh(geo, matD);
    dorso.rotation.y = Math.PI;
    const y = 0.014 + ALTO / 2;
    frente.position.set(0, y, 0.0006);
    dorso.position.set(0, y, -0.0006);

    grupo.add(base, anillo, frente, dorso);
    return { grupo, anillo, liberar: () => recursos.forEach((r) => r.dispose?.()) };
}

/* ------------------------------------------------------------------- interfaz */
export async function abrirAR(datos, origen) {
    // Tipografía del lienzo: si no está cargada aún, se pide (si falla, se usa Georgia)
    try {
        await Promise.race([document.fonts.load('700 40px "Cinzel Variable"'), new Promise((r) => setTimeout(r, 800))]);
    } catch { /* sin tipografía: Georgia */ }
    const img = await cargarImagen(datos.avatar);

    const overlay = el("div", "ar");
    overlay.setAttribute("role", "dialog");
    overlay.setAttribute("aria-modal", "true");
    overlay.setAttribute("aria-label", `Realidad aumentada: ${datos.nombre}`);

    const video = el("video", "ar-video");
    video.playsInline = true;
    video.muted = true;
    video.autoplay = true;
    video.hidden = true;
    const canvas = el("canvas", "ar-canvas");
    canvas.tabIndex = 0;
    canvas.setAttribute("aria-label", "Figura 3D del personaje. Flechas para girar, más y menos para el tamaño.");

    const barra = el("div", "ar-barra");
    const cerrar = el("button", "ar-btn ar-btn--cerrar", "✕ Cerrar");
    cerrar.type = "button";
    const titulo = el("p", "ar-titulo", datos.nombre);
    const acciones = el("div", "ar-acciones");
    const mk = (txt, titulo) => {
        const b = el("button", "ar-btn", txt);
        b.type = "button";
        b.title = titulo;
        return b;
    };
    const btnXR = mk("Anclar en la mesa", "Realidad aumentada con anclaje a superficies");
    const btnCam = mk("Cámara", "Usar la cámara como fondo");
    const btnGiro = mk("Girar", "Giro automático");
    const btnFoto = mk("Foto", "Guardar una imagen");
    btnXR.hidden = true;
    acciones.append(btnXR, btnCam, btnGiro, btnFoto);
    const aviso = el("p", "ar-aviso", "Cargando…");
    aviso.setAttribute("role", "status");
    barra.append(cerrar, titulo);
    overlay.append(video, canvas, barra, acciones, aviso);
    document.body.append(overlay);
    document.documentElement.classList.add("ar-abierto");
    cerrar.focus();

    /* --- three.js --- */
    let renderer;
    try {
        renderer = new WebGLRenderer({ canvas, alpha: true, antialias: true, preserveDrawingBuffer: true });
    } catch {
        aviso.textContent = "Tu navegador no permite gráficos 3D (WebGL).";
        return cierreSimple();
    }
    renderer.setClearColor(0x000000, 0);
    renderer.outputEncoding = sRGBEncoding;
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 2));

    const escena = new Scene();
    const camara = new PerspectiveCamera(48, 1, 0.01, 20);
    const camaraBase = new Vector3(0, 0.2, 0.62);
    camara.position.copy(camaraBase);
    camara.lookAt(0, 0.12, 0);
    escena.add(new AmbientLight(0xffffff, 0.9));
    const luz = new DirectionalLight(0xfff1d6, 1.1);
    luz.position.set(0.4, 0.8, 0.6);
    escena.add(luz);

    const { grupo, anillo, liberar } = crearFigura(datos, img);
    escena.add(grupo);

    // Retículo del modo WebXR
    const reticulo = new Mesh(
        new RingGeometry(0.06, 0.075, 40).rotateX(-Math.PI / 2),
        new MeshBasicMaterial({ color: 0xe3c25a }),
    );
    reticulo.matrixAutoUpdate = false;
    reticulo.visible = false;
    escena.add(reticulo);

    const est = { giro: 0, auto: !reducirMovimiento(), escala: 1, modo: "mesa", xr: null, hit: null, colocada: false, activo: true };
    btnGiro.setAttribute("aria-pressed", String(est.auto));

    function ajustar() {
        const w = overlay.clientWidth || innerWidth;
        const h = overlay.clientHeight || innerHeight;
        renderer.setSize(w, h, false);
        camara.aspect = w / h;
        // En pantallas estrechas se aleja la cámara para que la figura quepa
        camara.position.z = camaraBase.z * (camara.aspect < 0.8 ? 1.25 : 1);
        camara.updateProjectionMatrix();
    }
    ajustar();
    addEventListener("resize", ajustar);

    /* --- cámara de fondo --- */
    let flujo = null;
    async function encenderCamara() {
        if (!navigator.mediaDevices?.getUserMedia) throw new Error("sin cámara");
        flujo = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: "environment" } }, audio: false });
        video.srcObject = flujo;
        video.hidden = false;
        await video.play().catch(() => {});
        overlay.classList.remove("ar--mesa");
        est.modo = "camara";
        btnCam.setAttribute("aria-pressed", "true");
        aviso.textContent = "Arrastra para girar · pellizca para cambiar el tamaño";
    }
    function apagarCamara() {
        flujo?.getTracks().forEach((t) => t.stop());
        flujo = null;
        video.srcObject = null;
        video.hidden = true;
        overlay.classList.add("ar--mesa");
        est.modo = "mesa";
        btnCam.setAttribute("aria-pressed", "false");
        aviso.textContent = "Visor de mesa · arrastra para girar · pellizca o rueda para el tamaño";
    }

    /* --- gestos --- */
    const punteros = new Map();
    let distAnterior = 0;
    canvas.addEventListener("pointerdown", (e) => {
        canvas.setPointerCapture(e.pointerId);
        punteros.set(e.pointerId, { x: e.clientX, y: e.clientY });
        distAnterior = 0;
    });
    canvas.addEventListener("pointermove", (e) => {
        const p = punteros.get(e.pointerId);
        if (!p) return;
        const dx = e.clientX - p.x;
        p.x = e.clientX;
        p.y = e.clientY;
        if (punteros.size === 1) {
            est.giro += dx * 0.012;
        } else if (punteros.size === 2) {
            const [a, b] = [...punteros.values()];
            const dist = Math.hypot(a.x - b.x, a.y - b.y);
            if (distAnterior) est.escala = Math.min(3, Math.max(0.4, est.escala * (dist / distAnterior)));
            distAnterior = dist;
        }
    });
    const soltar = (e) => { punteros.delete(e.pointerId); distAnterior = 0; };
    canvas.addEventListener("pointerup", soltar);
    canvas.addEventListener("pointercancel", soltar);
    canvas.addEventListener("wheel", (e) => {
        e.preventDefault();
        est.escala = Math.min(3, Math.max(0.4, est.escala * (e.deltaY < 0 ? 1.08 : 0.92)));
    }, { passive: false });
    canvas.addEventListener("keydown", (e) => {
        if (e.key === "ArrowLeft") est.giro -= 0.2;
        else if (e.key === "ArrowRight") est.giro += 0.2;
        else if (e.key === "+" || e.key === "=") est.escala = Math.min(3, est.escala * 1.1);
        else if (e.key === "-") est.escala = Math.max(0.4, est.escala / 1.1);
        else return;
        e.preventDefault();
    });

    /* --- bucle de dibujo (el mismo para el modo normal y para WebXR) --- */
    const reloj = { t0: performance.now() };
    renderer.setAnimationLoop((tiempo, frame) => {
        if (!est.activo) return;
        const t = (tiempo - reloj.t0) / 1000;
        if (est.auto && !punteros.size) est.giro += 0.01;
        grupo.rotation.y = est.giro;
        grupo.scale.setScalar(est.escala);
        if (!reducirMovimiento()) anillo.material.color.setHSL(0.13, 0.7, 0.5 + 0.1 * Math.sin(t * 2.5));

        if (frame && est.hit) {
            const ref = renderer.xr.getReferenceSpace();
            const res = frame.getHitTestResults(est.hit);
            if (res.length && !est.colocada) {
                reticulo.visible = true;
                reticulo.matrix.fromArray(res[0].getPose(ref).transform.matrix);
            } else if (!est.colocada) {
                reticulo.visible = false;
            }
        }
        renderer.render(escena, camara);
    });

    /* --- WebXR (anclaje real a superficies) --- */
    async function iniciarXR() {
        try {
            const sesion = await navigator.xr.requestSession("immersive-ar", {
                requiredFeatures: ["hit-test"],
                optionalFeatures: ["dom-overlay"],
                domOverlay: { root: overlay },
            });
            apagarCamara();
            renderer.xr.enabled = true;
            renderer.xr.setReferenceSpaceType("local");
            await renderer.xr.setSession(sesion);
            est.xr = sesion;
            est.colocada = false;
            grupo.visible = false;
            overlay.classList.add("ar--xr");
            aviso.textContent = "Mueve el móvil hasta ver el anillo dorado y toca para colocar la figura.";
            const visor = await sesion.requestReferenceSpace("viewer");
            est.hit = await sesion.requestHitTestSource({ space: visor });
            sesion.addEventListener("select", () => {
                if (!reticulo.visible) return;
                grupo.position.setFromMatrixPosition(reticulo.matrix);
                grupo.visible = true;
                est.colocada = true;
                reticulo.visible = false;
                aviso.textContent = "Figura colocada. Toca otra vez para recolocarla.";
                // Un toque posterior vuelve a buscar sitio
                setTimeout(() => (est.colocada = false), 400);
            });
            sesion.addEventListener("end", finXR);
        } catch (err) {
            aviso.textContent = "No se pudo iniciar la RA con anclaje. Se mantiene la vista normal.";
            console.warn("WebXR:", err);
        }
    }
    function finXR() {
        est.xr = null;
        est.hit = null;
        renderer.xr.enabled = false;
        reticulo.visible = false;
        grupo.visible = true;
        grupo.position.set(0, 0, 0);
        overlay.classList.remove("ar--xr");
        ajustar();
        aviso.textContent = "Visor de mesa · arrastra para girar";
    }

    /* --- botones --- */
    btnXR.addEventListener("click", iniciarXR);
    btnCam.addEventListener("click", async () => {
        if (flujo) return apagarCamara();
        try { await encenderCamara(); } catch { aviso.textContent = "No hay acceso a la cámara. Seguimos en el visor de mesa."; }
    });
    btnGiro.addEventListener("click", () => {
        est.auto = !est.auto;
        btnGiro.setAttribute("aria-pressed", String(est.auto));
    });
    btnFoto.addEventListener("click", () => {
        try {
            const w = canvas.width;
            const h = canvas.height;
            const out = document.createElement("canvas");
            out.width = w;
            out.height = h;
            const ctx = out.getContext("2d");
            ctx.fillStyle = "#120309";
            ctx.fillRect(0, 0, w, h);
            if (!video.hidden && video.videoWidth) {
                const r = Math.max(w / video.videoWidth, h / video.videoHeight);
                ctx.drawImage(video, (w - video.videoWidth * r) / 2, (h - video.videoHeight * r) / 2, video.videoWidth * r, video.videoHeight * r);
            }
            renderer.render(escena, camara);
            ctx.drawImage(canvas, 0, 0);
            const a = document.createElement("a");
            a.download = `${(datos.nombre || "personaje").replace(/[^\p{L}\p{N}]+/gu, "-")}-ra.png`;
            a.href = out.toDataURL("image/png");
            a.click();
            aviso.textContent = "Imagen guardada.";
        } catch {
            aviso.textContent = "No se pudo guardar la imagen.";
        }
    });

    /* --- cierre y limpieza --- */
    function cierre() {
        if (!est.activo) return;
        est.activo = false;
        est.xr?.end().catch(() => {});
        renderer.setAnimationLoop(null);
        flujo?.getTracks().forEach((t) => t.stop());
        removeEventListener("resize", ajustar);
        document.removeEventListener("keydown", tecla);
        liberar();
        renderer.dispose();
        overlay.remove();
        document.documentElement.classList.remove("ar-abierto");
        origen?.focus?.();
    }
    function tecla(e) {
        if (e.key === "Escape") cierre();
    }
    document.addEventListener("keydown", tecla);
    cerrar.addEventListener("click", cierre);

    function cierreSimple() {
        document.addEventListener("keydown", tecla2);
        function tecla2(e) {
            if (e.key === "Escape") { overlay.remove(); document.documentElement.classList.remove("ar-abierto"); document.removeEventListener("keydown", tecla2); }
        }
        cerrar.addEventListener("click", () => { overlay.remove(); document.documentElement.classList.remove("ar-abierto"); });
    }

    /* --- modo inicial según lo que permita el dispositivo --- */
    apagarCamara();
    const soportaXR = await (navigator.xr?.isSessionSupported?.("immersive-ar") ?? Promise.resolve(false)).catch(() => false);
    btnXR.hidden = !soportaXR;
    if (navigator.mediaDevices?.getUserMedia && isSecureContext) {
        try {
            await encenderCamara();
        } catch {
            aviso.textContent = "Visor de mesa (permite la cámara para verla sobre tu entorno) · arrastra para girar";
        }
    } else {
        btnCam.hidden = true;
    }
}
