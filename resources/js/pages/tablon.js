/* «Me gusta» sin recargar la página. Sin JavaScript el formulario funciona igual. */
document.addEventListener("submit", async (e) => {
    const form = e.target.closest("[data-like]");
    if (!form) return;
    e.preventDefault();

    const boton = form.querySelector("button");
    boton.disabled = true;
    try {
        const r = await fetch(form.action, { method: "POST", body: new FormData(form), headers: { Accept: "application/json" } });
        if (!r.ok) throw new Error(r.status);
        const { liked, count } = await r.json();
        // El corazón sale en la carta y en la ventana: los dos deben coincidir
        document.querySelectorAll("[data-like]").forEach((f) => {
            if (f.action !== form.action) return;
            f.querySelector("button").setAttribute("aria-pressed", String(liked));
            f.querySelector("[data-n]").textContent = count;
        });
    } finally {
        boton.disabled = false;
    }
});

/* Paginación sin salto: pide la página siguiente, cambia las tarjetas y sube con animación.
   Sin JavaScript (o si algo falla) los enlaces funcionan como siempre. */
document.addEventListener("click", async (e) => {
    const enlace = e.target.closest(".paginacion a[href]");
    if (!enlace || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
    const destino = new URL(enlace.href, location.href);
    if (destino.origin !== location.origin) return;
    e.preventDefault();

    try {
        const r = await fetch(destino, { headers: { "X-Requested-With": "XMLHttpRequest", Accept: "text/html" }, credentials: "same-origin" });
        if (!r.ok) throw new Error(r.status);
        const nueva = new DOMParser().parseFromString(await r.text(), "text/html");
        const grid = nueva.querySelector(".tb-grid");
        const pie = nueva.querySelector(".paginacion");
        if (!grid) throw new Error("sin tarjetas");

        document.querySelector(".tb-grid").replaceWith(grid);
        const actual = document.querySelector(".paginacion");
        if (pie) actual?.replaceWith(pie);
        else actual?.remove();

        history.pushState({ tablon: true }, "", destino);
        document.title = nueva.title || document.title;
        const reducido = matchMedia("(prefers-reduced-motion: reduce)").matches;
        window.scrollTo({ top: 0, behavior: reducido ? "auto" : "smooth" });
    } catch {
        location.href = destino.href; // plan B: navegación normal
    }
});

// Al volver atrás con el botón del navegador se recarga la página que toque
window.addEventListener("popstate", () => location.reload());
