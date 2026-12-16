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
