/* ============================================================================
   Gremio de Héroes: vista Carrusel / Cuadrícula.
   Sin JS queda la cuadrícula. Con JS (y 2+ personajes) se ofrece el carrusel,
   que es la vista por defecto; la elección se recuerda en este navegador.
   ============================================================================ */

import "./personajes-carpetas.js";

const raiz = document.querySelector("[data-pj-carrusel]");
const contenedor = document.querySelector(".contenedor");
const conmutador = document.querySelector("[data-pj-vistas]");

if (raiz && contenedor && conmutador) {
    const slides = [...raiz.querySelectorAll("[data-pj-slide]")];
    const puntos = [...raiz.querySelectorAll("[data-pj-punto]")];
    const anuncio = raiz.querySelector("[data-pj-anuncio]");
    const total = slides.length;
    const CLAVE = "pj-vista";
    let actual = 0;
    let temporizador = 0;
    // Posición de cada carta respecto a la central (…, -2, -1, 0, 1, 2, …). Al avanzar de una en una se
    // mueve la tira entera: la que sale se desliza fuera por un borde y la nueva entra por el otro, como el original.
    const pos = slides.map(() => 0);

    // Posición «canónica»: la ventana de `total` posiciones consecutivas más cercana a la central
    function canonica(i, centro = actual) {
        let d = (((i - centro) % total) + total) % total;
        if (d > total / 2) d -= total;
        return d;
    }

    // Coloca una carta; con animar=false lo hace sin transición (para saltos invisibles fuera de la escena)
    function colocar(i, valor, animar = true) {
        const slide = slides[i];
        pos[i] = valor;
        if (!animar) slide.style.transition = "none";
        slide.style.setProperty("--d", valor);
        const a = Math.abs(valor);
        slide.dataset.pos = a <= 2 ? String(valor) : "far";
        slide.setAttribute("aria-hidden", valor === 0 ? "false" : "true");
        if (!animar) {
            void slide.offsetWidth; // aplica el estilo sin transición antes de volver a activarla
            slide.style.transition = "";
        }
    }

    const quitarCopias = () => {
        clearTimeout(temporizador);
        raiz.querySelectorAll("[data-pj-copia]").forEach((c) => c.remove());
    };

    // Copia de una carta que se desliza hasta salir, mientras la original entra por el otro lado
    function despedir(i, hasta) {
        const copia = slides[i].cloneNode(true);
        copia.removeAttribute("data-pj-slide");
        copia.setAttribute("data-pj-copia", "");
        copia.setAttribute("aria-hidden", "true");
        copia.setAttribute("inert", "");
        slides[i].parentNode.append(copia);
        void copia.offsetWidth;
        copia.style.setProperty("--d", hasta);
        copia.dataset.pos = Math.abs(hasta) <= 2 ? String(hasta) : "far";
    }

    function pintarEstado(anunciar) {
        puntos.forEach((p, i) => i === actual ? p.setAttribute("aria-current", "true") : p.removeAttribute("aria-current"));
        if (anunciar && anuncio) anuncio.textContent = slides[actual].getAttribute("aria-label");
    }

    function irA(destino, anunciar = true) {
        destino = ((destino % total) + total) % total;
        if (destino === actual) return;

        quitarCopias();

        let delta = (((destino - actual) % total) + total) % total;
        if (delta > total / 2) delta -= total;
        actual = destino;

        // Toda la tira se desplaza «delta» posiciones
        slides.forEach((_, i) => {
            const nueva = canonica(i);
            const continua = pos[i] - delta;
            if (nueva !== continua) {
                // Da la vuelta: sale una copia por un borde y la carta entra por el contrario
                despedir(i, continua);
                colocar(i, nueva + delta, false);
            }
            colocar(i, nueva);
        });
        temporizador = setTimeout(quitarCopias, 520);

        pintarEstado(anunciar);
    }

    if (total < 2) raiz.querySelectorAll("[data-pj-nav], .pj-puntos").forEach((e) => (e.hidden = true));
    slides.forEach((_, i) => colocar(i, canonica(i), false));
    pintarEstado(false);

    let deslizado = false;

    raiz.addEventListener("click", (e) => {
        // El clic que llega al soltar tras deslizar no debe mover otra vez
        if (deslizado) { deslizado = false; return; }

        const nav = e.target.closest("[data-pj-nav]");
        if (nav) return irA(actual + Number(nav.dataset.pjNav));

        const punto = e.target.closest("[data-pj-punto]");
        if (punto) return irA(Number(punto.dataset.pjPunto));

        // Pulsar una carta lateral la trae al centro (si no se pulsó un enlace o botón)
        const slide = e.target.closest("[data-pj-slide]");
        if (slide && !e.target.closest("a, button, form")) {
            const i = slides.indexOf(slide);
            if (i !== actual) irA(i);
        }
    });

    raiz.addEventListener("keydown", (e) => {
        if (e.target !== raiz) return;
        if (e.key === "ArrowLeft") { e.preventDefault(); irA(actual - 1); }
        if (e.key === "ArrowRight") { e.preventDefault(); irA(actual + 1); }
    });

    // Deslizar con el dedo o el ratón
    let inicioX = null;
    const escena = raiz.querySelector(".pj-escena");
    escena.addEventListener("pointerdown", (e) => {
        if (e.target.closest("a, button, form")) return;
        inicioX = e.clientX;
        deslizado = false;
    });
    escena.addEventListener("pointerup", (e) => {
        if (inicioX === null) return;
        const dx = e.clientX - inicioX;
        inicioX = null;
        if (Math.abs(dx) > 45) {
            deslizado = true;
            irA(actual + (dx < 0 ? 1 : -1));
        }
    });
    escena.addEventListener("pointercancel", () => { inicioX = null; });

    function vista(nombre, guardar = true) {
        const carrusel = nombre === "carrusel";
        raiz.hidden = !carrusel;
        contenedor.dataset.pjVistaActiva = carrusel ? "carrusel" : "cuadricula";
        conmutador.querySelectorAll("[data-pj-vista]").forEach((b) =>
            b.setAttribute("aria-pressed", String(b.dataset.pjVista === nombre)));
        if (guardar) { try { localStorage.setItem(CLAVE, nombre); } catch { /* sin almacenamiento */ } }
    }

    conmutador.addEventListener("click", (e) => {
        const b = e.target.closest("[data-pj-vista]");
        if (b) vista(b.dataset.pjVista);
    });

    let guardada = "carrusel";
    try { guardada = localStorage.getItem(CLAVE) || "carrusel"; } catch { /* idem */ }

    conmutador.hidden = false;
    vista(guardada === "cuadricula" ? "cuadricula" : "carrusel", false);

    // Avance automático. Se para mientras lo miras o usas, y si el sistema pide menos movimiento.
    const PAUSA = 4000;
    const quieto = matchMedia("(prefers-reduced-motion: reduce)");
    const conRaton = matchMedia("(hover: hover)");
    let reloj = 0;
    let pausado = false;
    const botonPausa = raiz.querySelector("[data-pj-pausa]");
    if (botonPausa) {
        botonPausa.hidden = total < 2 || quieto.matches;
        botonPausa.addEventListener("click", () => {
            pausado = !pausado;
            botonPausa.setAttribute("aria-pressed", String(pausado));
            botonPausa.textContent = pausado ? "Reanudar el carrusel" : "Pausar el carrusel";
        });
    }

    const ocupado = () =>
        pausado || quieto.matches || document.hidden || raiz.hidden || inicioX !== null ||
        (conRaton.matches && escena.matches(":hover")) ||
        raiz.matches(":focus-visible") || raiz.querySelector(":focus-visible") ||
        document.querySelector("dialog[open]");

    // Tras cada toque se vuelve a contar desde cero
    function programar() {
        clearInterval(reloj);
        reloj = setInterval(() => { if (!ocupado()) irA(actual + 1, false); }, PAUSA);
    }

    if (total > 1) {
        ["click", "keydown", "pointerup"].forEach((tipo) => raiz.addEventListener(tipo, programar));
        escena.addEventListener("pointerleave", programar);
        programar();
    }
}
