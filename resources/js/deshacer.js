/* ============================================================================
   DESHACER AL BORRAR
   <form data-deshacer="Nombre"> …</form>
   En vez de pedir confirmación, oculta el elemento (el más cercano con data-deshacer-item,
   o su article/li/tr) y muestra un aviso «Deshacer» durante unos segundos. Si no se pulsa,
   se envía el formulario. Si se sale de la página antes, se envía igualmente (sendBeacon).
   ============================================================================ */
const ESPERA_MS = 7000;
const pendientes = new Set();

function elementoDe(form) {
    return form.closest("[data-deshacer-item]") ?? form.closest("article, li, tr") ?? form;
}

function avisoDeshacer(texto, alDeshacer) {
    const contenedor = document.getElementById("toasts");
    if (!contenedor) return { quitar() {} };
    const el = document.createElement("div");
    el.className = "toast toast-exito toast-deshacer";
    el.setAttribute("role", "status");
    const t = document.createElement("span");
    t.className = "toast-texto";
    t.textContent = texto;
    const b = document.createElement("button");
    b.type = "button";
    b.className = "toast-accion";
    b.textContent = "Deshacer";
    b.addEventListener("click", alDeshacer);
    el.append(t, b);
    contenedor.append(el);
    return {
        quitar() {
            el.classList.add("saliendo");
            setTimeout(() => el.remove(), 350);
        },
    };
}

document.addEventListener(
    "submit",
    (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.deshacer === undefined) return;
        if (form._enviar) return; // ya vencido el plazo: que siga

        e.preventDefault();
        e.stopImmediatePropagation();
        if (pendientes.has(form)) return;

        const item = elementoDe(form);
        const display = item.style.display;
        item.style.display = "none";
        pendientes.add(form);

        let aviso;
        const timer = setTimeout(() => {
            pendientes.delete(form);
            aviso?.quitar();
            form._enviar = true;
            form.requestSubmit();
        }, ESPERA_MS);

        form._cancelar = () => {
            clearTimeout(timer);
            pendientes.delete(form);
            item.style.display = display;
            aviso?.quitar();
        };
        const nombre = form.dataset.deshacer || "Elemento";
        aviso = avisoDeshacer(`«${nombre}» eliminado.`, form._cancelar);
    },
    true,
);

// Si se cierra o se cambia de página con algo pendiente, se borra de todos modos
window.addEventListener("pagehide", () => {
    for (const form of pendientes) {
        navigator.sendBeacon?.(form.action, new FormData(form));
    }
    pendientes.clear();
});
