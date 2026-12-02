/* ============================================================================
   LIBRO — pasa la hoja al navegar entre secciones, con sonido de papel opcional
   y apertura de la tapa en la primera visita de la sesión.
   Respeta las preferencias del grimorio (html[data-anim|data-sonido]) y
   «reducir movimiento». Sin JS, o con animaciones en «ninguna», se navega normal.
   ============================================================================ */
const raiz = document.documentElement;
const pagina = () => document.querySelector(".libro-pagina");
// Manda la opción «Animaciones» del grimorio del usuario (en Perfil puede dejarlas en «ninguna»)
const modo = () => raiz.dataset.anim || "completas";
// Chrome/Edge/Safari recientes pasan la hoja solos (View Transitions entre páginas): ahí no hay que interceptar
const nativo = "PageSwapEvent" in window && CSS.supports("view-transition-name: hoja");
const DURACION = { completas: 560, suaves: 260, ninguna: 0 };

/* ---------- Sonido: un «frufrú» de papel sintetizado (sin archivos de audio) ---------- */
let audio;
function sonidoPapel() {
    if (raiz.dataset.sonido !== "si") return;
    try {
        audio ??= new (window.AudioContext || window.webkitAudioContext)();
        if (audio.state === "suspended") audio.resume();
        const dur = 0.42;
        const buffer = audio.createBuffer(1, Math.floor(audio.sampleRate * dur), audio.sampleRate);
        const datos = buffer.getChannelData(0);
        for (let i = 0; i < datos.length; i++) datos[i] = (Math.random() * 2 - 1) * (1 - i / datos.length);
        const ruido = audio.createBufferSource();
        ruido.buffer = buffer;
        const filtro = audio.createBiquadFilter();
        filtro.type = "bandpass";
        filtro.Q.value = 0.9;
        filtro.frequency.setValueAtTime(900, audio.currentTime);
        filtro.frequency.exponentialRampToValueAtTime(4200, audio.currentTime + dur * 0.7);
        const volumen = audio.createGain();
        volumen.gain.setValueAtTime(0.0001, audio.currentTime);
        volumen.gain.exponentialRampToValueAtTime(0.22, audio.currentTime + 0.08);
        volumen.gain.exponentialRampToValueAtTime(0.0001, audio.currentTime + dur);
        ruido.connect(filtro).connect(volumen).connect(audio.destination);
        ruido.start();
    } catch {
        /* sin audio disponible: se ignora */
    }
}
window.sonidoPapel = sonidoPapel; // la vista previa del perfil lo usa

/* ---------- Pasar la hoja ---------- */
function esEnlaceInterno(a, e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return false;
    if (a.target && a.target !== "_self") return false;
    if (a.hasAttribute("download") || a.hasAttribute("data-sin-hoja") || a.hasAttribute("data-lightbox")) return false;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin) return false;
    if (url.pathname === location.pathname && url.search === location.search) return false; // ancla o misma página
    if (/\.(pdf|png|jpe?g|webp|svg|zip)$/i.test(url.pathname) || url.pathname.includes("/exportar/descargar")) return false;
    return true;
}

let pasando = false;

document.addEventListener("click", (e) => {
    const a = e.target.closest?.("a[href]");
    const hoja = pagina();
    const m = modo();
    if (!a || !hoja || pasando || m === "ninguna" || !esEnlaceInterno(a, e)) return;

    if (nativo) { sonidoPapel(); return; } // la transición de hoja la hace el navegador

    e.preventDefault();
    pasando = true;
    sonidoPapel();

    // El giro se centra en lo que el usuario está viendo, aunque haya hecho scroll
    const caja = hoja.getBoundingClientRect();
    const y = Math.min(Math.max(innerHeight / 2 - caja.top, 0), caja.height);
    hoja.style.transformOrigin = `left ${y}px`;
    hoja.classList.add("pasando");

    setTimeout(() => { location.href = a.href; }, DURACION[m]);
});

// Al volver con «atrás» (caché del navegador) la hoja debe estar en su sitio
addEventListener("pageshow", (e) => {
    const hoja = pagina();
    if (!hoja) return;
    pasando = false;
    hoja.classList.remove("pasando");
    hoja.style.transformOrigin = "";
    if (!nativo && !e.persisted && modo() !== "ninguna") {
        hoja.classList.add("entrando");
        setTimeout(() => hoja.classList.remove("entrando"), 700);
    }
});

/* ---------- Apertura de la tapa (una vez por sesión, solo con animaciones completas) ---------- */
function abrirLibro() {
    raiz.classList.remove("con-intro");
    // Solo cuenta como «abierto» si hay libro en pantalla (el login no lo tiene)
    if (modo() !== "completas" || !document.querySelector(".libro")) return;
    try { sessionStorage.setItem("grimorio-abierto", "1"); } catch { /* modo privado */ }

    const intro = document.createElement("div");
    intro.className = "libro-intro";
    intro.setAttribute("aria-hidden", "true");
    intro.innerHTML =
        '<div class="intro-tapa"><div class="intro-marco"><span class="intro-emblema"></span>' +
        '<p class="intro-titulo">Dungeons</p><p class="intro-sub">for Dummies</p></div></div>';
    const quitar = () => intro.remove();
    intro.addEventListener("click", quitar);
    intro.addEventListener("animationend", (e) => { if (e.animationName === "intro-fondo") quitar(); });
    document.body.append(intro);
    setTimeout(sonidoPapel, 1000);
    setTimeout(quitar, 3200); // red de seguridad
}

// ?apertura=1 (botón del Perfil) repite la animación aunque ya se haya visto en esta sesión
const forzar = new URLSearchParams(location.search).has("apertura");
let yaAbierto = false;
try { yaAbierto = !forzar && !!sessionStorage.getItem("grimorio-abierto"); } catch { /* sin sessionStorage */ }

if (raiz.classList.contains("con-intro") || (!yaAbierto && modo() === "completas")) {
    if (yaAbierto) raiz.classList.remove("con-intro");
    else abrirLibro();
}

// Si la transición de hoja se aborta (p. ej. al redimensionar a mitad), no es un error: se ignora
for (const evento of ["pagereveal", "pageswap"]) {
    addEventListener(evento, (e) => {
        const t = e.viewTransition;
        if (!t) return;
        for (const promesa of [t.ready, t.finished, t.updateCallbackDone]) promesa?.catch(() => {});
    });
}
