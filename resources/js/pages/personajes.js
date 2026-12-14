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

    function distancia(i) {
        let d = (((i - actual) % total) + total) % total;
        if (d > total / 2) d -= total;
        return d;
    }

    function pintar(anunciar) {
        slides.forEach((slide, i) => {
            const d = distancia(i);
            slide.style.setProperty("--d", d);
            slide.dataset.pos = Math.abs(d) <= 1 ? String(d) : "far";
            // Solo la central es accesible por teclado/lector: el resto se activa al pulsarlo
            slide.toggleAttribute("inert", d !== 0);
            slide.setAttribute("aria-hidden", d === 0 ? "false" : "true");
        });
        puntos.forEach((p, i) => i === actual ? p.setAttribute("aria-current", "true") : p.removeAttribute("aria-current"));
        if (anunciar && anuncio) anuncio.textContent = slides[actual].getAttribute("aria-label");
    }

    function irA(i, anunciar = true) {
        actual = ((i % total) + total) % total;
        pintar(anunciar);
    }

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
    pintar(false);
    vista(guardada === "cuadricula" ? "cuadricula" : "carrusel", false);
}
