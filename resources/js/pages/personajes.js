/* ============================================================================
   Gremio de Héroes: vista Carrusel / Cuadrícula.
   Sin JS queda la cuadrícula. Con JS (y 2+ personajes) se ofrece el carrusel,
   que es la vista por defecto; la elección se recuerda en este navegador.
   ============================================================================ */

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
    // Posición continua de cada carta respecto a la central (…, -2, -1, 0, 1, 2, …). Al avanzar de una en una se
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
        slide.toggleAttribute("inert", valor !== 0);
        slide.setAttribute("aria-hidden", valor === 0 ? "false" : "true");
        if (!animar) {
            void slide.offsetWidth; // aplica el estilo sin transición antes de volver a activarla
            slide.style.transition = "";
        }
    }

    // Lleva cada carta a su posición canónica sin animar (lo que quedó pendiente tras una animación)
    function normalizar() {
        clearTimeout(temporizador);
        slides.forEach((_, i) => {
            if (pos[i] !== canonica(i)) colocar(i, canonica(i), false);
        });
    }

    function pintarEstado(anunciar) {
        puntos.forEach((p, i) => i === actual ? p.setAttribute("aria-current", "true") : p.removeAttribute("aria-current"));
        if (anunciar && anuncio) anuncio.textContent = slides[actual].getAttribute("aria-label");
    }

    function irA(destino, anunciar = true) {
        destino = ((destino % total) + total) % total;
        if (destino === actual) return;

        normalizar();

        let delta = (((destino - actual) % total) + total) % total;
        if (delta > total / 2) delta -= total;
        actual = destino;

        slides.forEach((slide, i) => {
            const nueva = canonica(i);
            if (Math.abs(delta) !== 1) return colocar(i, nueva); // salto de varias cartas: se recolocan todas

            const continua = pos[i] - delta; // la tira se desplaza una posición
            if (Math.abs(continua) > 2) return colocar(i, nueva, false); // ya estaba fuera de la escena: salto invisible
            colocar(i, continua);
        });

        // Las cartas que salen por un borde reaparecen en el otro (fuera de la escena) cuando termina el deslizamiento
        temporizador = setTimeout(() => {
            slides.forEach((slide, i) => {
                if (pos[i] === canonica(i)) return;
                const visible = Math.abs(canonica(i)) <= 1;
                colocar(i, canonica(i), false);
                if (visible) { // con muy pocos personajes reaparece dentro: aparece suavemente
                    slide.style.opacity = "0";
                    requestAnimationFrame(() => { slide.style.transition = "opacity 0.35s"; slide.style.opacity = ""; });
                    setTimeout(() => { slide.style.transition = ""; }, 400);
                }
            });
        }, 520);

        pintarEstado(anunciar);
    }

    slides.forEach((_, i) => colocar(i, canonica(i), false));
    pintarEstado(false);

    raiz.addEventListener("click", (e) => {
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
    });
    escena.addEventListener("pointerup", (e) => {
        if (inicioX === null) return;
        const dx = e.clientX - inicioX;
        inicioX = null;
        if (Math.abs(dx) > 45) irA(actual + (dx < 0 ? 1 : -1));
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
}
