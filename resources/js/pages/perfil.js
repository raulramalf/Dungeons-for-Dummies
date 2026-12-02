/* PERFIL — vista previa en vivo del grimorio: cada opción cambia el atributo data-* del <html> */
const form = document.querySelector("[data-grimorio-form]");

if (form) {
    const raiz = document.documentElement;

    form.addEventListener("change", (e) => {
        const radio = e.target.closest('input[type="radio"]');
        if (!radio) return;
        raiz.dataset[radio.name] = radio.value;
        if (radio.name === "sonido" && radio.value === "si") window.sonidoPapel?.();
    });

    form.querySelector("[data-grimorio-restablecer]")?.addEventListener("click", () => {
        form.querySelectorAll('input[type="radio"]').forEach((radio) => {
            radio.checked = radio.value === radio.dataset.defecto;
            if (radio.checked) raiz.dataset[radio.name] = radio.value;
        });
    });
}

// Aviso si el sistema pide reducir movimiento (el libro anima igualmente según la opción elegida)
if (matchMedia("(prefers-reduced-motion: reduce)").matches) {
    document.querySelector("[data-aviso-movimiento]")?.removeAttribute("hidden");
}
