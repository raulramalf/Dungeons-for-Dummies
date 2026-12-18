/* Filas de rasgos que se añaden y quitan en los formularios de homebrew. */
import { iniciarEditores } from "../editor-rico.js";

let siguiente = Date.now();
iniciarEditores();

/* «Añadir a campaña»: la URL del formulario sigue a la campaña elegida. */
document.addEventListener("change", (e) => {
    const destino = e.target.closest("[data-destino]");
    if (destino) destino.form.action = destino.value;
});

document.addEventListener("click", (e) => {
    const anadir = e.target.closest("[data-anadir-rasgo]");
    if (anadir) {
        const caja = anadir.closest("[data-rasgos]");
        const html = caja.querySelector("template").innerHTML.replaceAll("__i__", siguiente++);
        caja.querySelector("[data-filas]").insertAdjacentHTML("beforeend", html);
        iniciarEditores(caja.querySelector("[data-filas]").lastElementChild);
        return;
    }
    e.target.closest("[data-quitar-rasgo]")?.closest("[data-rasgo]").remove();
});
