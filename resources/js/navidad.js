/* Nieve muy leve sobre la página. Se respeta «reducir movimiento» y se puede apagar. */
const CLAVE = "nieve";

function apagada() {
    try {
        return localStorage.getItem(CLAVE) === "off";
    } catch {
        return false;
    }
}

function iniciar(canvas) {
    const ctx = canvas.getContext("2d");
    if (!ctx) return null;
    let copos = [];
    let ancho = 0;
    let alto = 0;
    let animando = false;
    let ultimo = 0;
    let frame = 0;

    const medir = () => {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        ancho = window.innerWidth;
        alto = window.innerHeight;
        canvas.width = Math.round(ancho * dpr);
        canvas.height = Math.round(alto * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        // Pocos copos: uno por cada ~28 000 px², entre 18 y 60
        const n = Math.max(18, Math.min(60, Math.round((ancho * alto) / 28000)));
        copos = Array.from({ length: n }, () => nuevo(true));
    };

    const nuevo = (enCualquierAltura) => ({
        x: Math.random() * ancho,
        y: enCualquierAltura ? Math.random() * alto : -6,
        r: 0.8 + Math.random() * 1.8,
        v: 12 + Math.random() * 22, // px por segundo: caída lenta
        deriva: Math.random() * Math.PI * 2,
        a: 0.25 + Math.random() * 0.4,
    });

    const pintar = (t) => {
        if (!animando) return;
        frame = requestAnimationFrame(pintar);
        const dt = Math.min(0.1, (t - (ultimo || t)) / 1000);
        if (t - ultimo < 33) return; // ~30 fps es de sobra
        ultimo = t;
        ctx.clearRect(0, 0, ancho, alto);
        for (const c of copos) {
            c.deriva += dt * 0.6;
            c.y += c.v * dt;
            c.x += Math.sin(c.deriva) * 8 * dt;
            if (c.y > alto + 6) Object.assign(c, nuevo(false));
            ctx.globalAlpha = c.a;
            ctx.beginPath();
            ctx.arc(c.x, c.y, c.r, 0, Math.PI * 2);
            ctx.fillStyle = "#fff";
            ctx.fill();
        }
    };

    const control = {
        on() {
            if (animando) return;
            canvas.hidden = false;
            animando = true;
            ultimo = 0;
            frame = requestAnimationFrame(pintar);
        },
        off() {
            animando = false;
            cancelAnimationFrame(frame);
            ctx.clearRect(0, 0, ancho, alto);
            canvas.hidden = true;
        },
    };

    medir();
    window.addEventListener("resize", medir);
    return control;
}

document.addEventListener("DOMContentLoaded", () => {
    const canvas = document.querySelector("[data-nieve]");
    if (!canvas) return;
    const botones = document.querySelectorAll("[data-nieve-boton]");
    const movimiento = window.matchMedia("(prefers-reduced-motion: reduce)");
    const nieve = iniciar(canvas);
    if (!nieve) return;

    let encendida = !apagada() && !movimiento.matches;
    const aplicar = () => {
        if (encendida && !document.hidden) nieve.on();
        else nieve.off();
        botones.forEach((b) => b.setAttribute("aria-pressed", String(encendida)));
    };

    botones.forEach((b) =>
        b.addEventListener("click", () => {
            encendida = !encendida;
            try {
                localStorage.setItem(CLAVE, encendida ? "on" : "off");
            } catch {
                /* sin almacenamiento: solo en esta visita */
            }
            aplicar();
        }),
    );
    document.addEventListener("visibilitychange", aplicar);
    aplicar();
});
