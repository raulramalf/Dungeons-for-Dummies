/* =====================================================================
   SOLSTICIO DE INVIERNO: nieve con chispas arcanas, interruptor «Modo Invierno». Solo actúa si el servidor pintó la decoración.
   Respeta «reducir movimiento» y se pausa con la pestaña oculta.
   ===================================================================== */
const COOKIE = "modo_invierno";

function guardarModo(encendido) {
    const unAnio = 60 * 60 * 24 * 365;
    document.cookie = `${COOKIE}=${encendido ? "on" : "off"}; path=/; max-age=${unAnio}; SameSite=Lax`;
}

function iniciarNieve(canvas) {
    const ctx = canvas.getContext("2d");
    if (!ctx) return null;
    let copos = [];
    let ancho = 0;
    let alto = 0;
    let animando = false;
    let ultimo = 0;
    let frame = 0;

    const nuevo = (enCualquierAltura) => {
        const chispa = Math.random() < 0.12; // ~1 de cada 8: chispa arcana dorada
        return {
            x: Math.random() * ancho,
            y: enCualquierAltura ? Math.random() * alto : -6,
            r: chispa ? 0.9 + Math.random() * 1.1 : 1 + Math.random() * 2.2,
            v: chispa ? 6 + Math.random() * 10 : 12 + Math.random() * 22, // px/s: caída lenta
            deriva: Math.random() * Math.PI * 2,
            a: chispa ? 0.45 + Math.random() * 0.4 : 0.4 + Math.random() * 0.45,
            fase: Math.random() * Math.PI * 2,
            chispa,
        };
    };

    const medir = () => {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        ancho = window.innerWidth;
        alto = window.innerHeight;
        canvas.width = Math.round(ancho * dpr);
        canvas.height = Math.round(alto * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        const n = Math.max(30, Math.min(110, Math.round((ancho * alto) / 15000)));
        copos = Array.from({ length: n }, () => nuevo(true));
    };

    const dibujar = (dt) => {
        ctx.clearRect(0, 0, ancho, alto);
        for (const c of copos) {
            c.deriva += dt * 0.6;
            c.fase += dt * 2.2;
            c.y += c.v * dt;
            c.x += Math.sin(c.deriva) * 8 * dt;
            if (c.y > alto + 6) Object.assign(c, nuevo(false));
            if (c.chispa) {
                // Titila despacio y deja un halo cálido
                ctx.globalAlpha = c.a * (0.55 + 0.45 * Math.sin(c.fase));
                ctx.shadowColor = "rgba(240, 196, 90, 0.9)";
                ctx.shadowBlur = 6;
                ctx.fillStyle = "#f3d58a";
            } else {
                ctx.globalAlpha = c.a;
                ctx.shadowBlur = 0;
                ctx.fillStyle = "#eef4f8";
            }
            ctx.beginPath();
            ctx.arc(c.x, c.y, c.r, 0, Math.PI * 2);
            ctx.fill();
        }
        ctx.shadowBlur = 0;
    };

    const pintar = (t) => {
        if (!animando) return;
        frame = requestAnimationFrame(pintar);
        const dt = Math.min(0.1, (t - (ultimo || t)) / 1000);
        if (t - ultimo < 33) return; // ~30 fps es de sobra
        ultimo = t;
        dibujar(dt);
    };

    medir();
    window.addEventListener("resize", () => {
        medir();
        if (!animando && !canvas.hidden) dibujar(0);
    });
    return {
        on() {
            if (animando) return;
            canvas.hidden = false;
            animando = true;
            ultimo = 0;
            frame = requestAnimationFrame(pintar);
        },
        // Con «reducir movimiento»: nieve quieta (un solo dibujo, sin animación)
        quieta() {
            animando = false;
            cancelAnimationFrame(frame);
            canvas.hidden = false;
            dibujar(0);
        },
        off() {
            animando = false;
            cancelAnimationFrame(frame);
            ctx.clearRect(0, 0, ancho, alto);
            canvas.hidden = true;
        },
    };
}

document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll("[data-invierno-boton]").forEach((b) =>
        b.addEventListener("click", () => {
            guardarModo(b.getAttribute("aria-pressed") !== "true");
            window.location.reload();
        }),
    );

    const canvas = document.querySelector("[data-nieve]");
    if (!canvas) return;
    const nieve = iniciarNieve(canvas);
    if (!nieve) return;
    const movimiento = window.matchMedia("(prefers-reduced-motion: reduce)");
    const aplicar = () => {
        if (movimiento.matches) nieve.quieta();
        else if (!document.hidden) nieve.on();
        else nieve.off();
    };
    document.addEventListener("visibilitychange", aplicar);
    movimiento.addEventListener?.("change", aplicar);
    aplicar();
});

/* ---------- Destellos al pulsar y salpicado de nieve/confeti del d20 ---------- */
const decoracionActiva = () =>
    document.documentElement.hasAttribute("data-navidad") &&
    !window.matchMedia("(prefers-reduced-motion: reduce)").matches;

function lanzarParticulas(x, y, n, crear, alcance, duracion) {
    for (let i = 0; i < n; i++) {
        const el = crear(i);
        const ang = Math.random() * Math.PI * 2;
        const dist = alcance * (0.4 + Math.random() * 0.6);
        const dx = Math.cos(ang) * dist;
        const dy = Math.sin(ang) * dist;
        el.style.left = `${x}px`;
        el.style.top = `${y}px`;
        document.body.appendChild(el);
        const anim = el.animate(
            [
                { transform: "translate(-50%, -50%) scale(0.4) rotate(0deg)", opacity: 1 },
                { transform: `translate(calc(-50% + ${dx}px), calc(-50% + ${dy + alcance * 0.35}px)) scale(1) rotate(${Math.random() * 360}deg)`, opacity: 0 },
            ],
            { duration: duracion * (0.7 + Math.random() * 0.5), easing: "cubic-bezier(.2,.7,.3,1)" },
        );
        anim.onfinish = () => el.remove();
    }
}

const SIMBOLOS = ["✦", "❄", "✧", "❅"];
const COLORES = ["#f3d58a", "#eef4f8", "#ff8a8a", "#bfe3ff"];

document.addEventListener("pointerdown", (e) => {
    if (e.button !== 0 || !decoracionActiva()) return;
    lanzarParticulas(
        e.clientX,
        e.clientY,
        7,
        () => {
            const el = document.createElement("span");
            el.className = "destello-nav";
            el.textContent = SIMBOLOS[Math.floor(Math.random() * SIMBOLOS.length)];
            el.style.fontSize = `${9 + Math.random() * 9}px`;
            el.style.color = COLORES[Math.floor(Math.random() * COLORES.length)];
            return el;
        },
        34,
        700,
    );
});

/** Nieve alrededor del d20; con un 20, confeti rojo y dorado. */
export function salpicarD20(container, resultado) {
    if (!decoracionActiva()) return;
    const r = container.getBoundingClientRect();
    const x = r.left + r.width / 2;
    const y = r.top + r.height / 2;
    const alcance = Math.min(r.width, r.height) * 0.6;
    lanzarParticulas(
        x,
        y,
        resultado === 20 ? 46 : 22,
        (i) => {
            const el = document.createElement("span");
            if (resultado === 20 && i % 2 === 0) {
                el.className = "confeti-nav";
                el.style.width = `${5 + Math.random() * 4}px`;
                el.style.height = `${8 + Math.random() * 5}px`;
                el.style.background = ["#d3262f", "#e6c25a", "#f8f6f0", "#2d7a4a"][i % 4];
            } else {
                el.className = "destello-nav";
                el.textContent = "❄";
                el.style.fontSize = `${10 + Math.random() * 10}px`;
                el.style.color = "#eef4f8";
            }
            return el;
        },
        alcance,
        resultado === 20 ? 1400 : 1000,
    );
}
