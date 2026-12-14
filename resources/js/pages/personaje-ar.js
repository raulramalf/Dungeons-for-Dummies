/* ============================================================================
   Botones «Ver en RA» (ficha y listado de personajes).
   El visor (js/ar.js, con three.js) se descarga solo al pulsar el botón.
   Los datos del personaje viajan en data-ar (JSON escapado por Blade).
   ============================================================================ */
import { toast } from "../ui.js";

let modulo = null;

document.addEventListener("click", async (e) => {
    const boton = e.target.closest("[data-ar]");
    if (!boton || boton.dataset.cargando) return;

    let datos;
    try {
        datos = JSON.parse(boton.dataset.ar);
    } catch {
        return;
    }

    boton.dataset.cargando = "1";
    boton.setAttribute("aria-busy", "true");
    try {
        modulo ??= import("../ar.js");
        const { abrirAR } = await modulo;
        await abrirAR(datos, boton);
    } catch (err) {
        console.error(err);
        modulo = null;
        toast("No se pudo abrir la realidad aumentada en este dispositivo.", "error");
    } finally {
        delete boton.dataset.cargando;
        boton.removeAttribute("aria-busy");
    }
});
