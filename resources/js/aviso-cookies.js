/* Aviso de cookies: se muestra hasta que el usuario lo acepta. */
const CLAVE = "aviso-cookies-aceptado";

function leer() {
    try {
        return localStorage.getItem(CLAVE);
    } catch {
        return null;
    }
}

document.addEventListener("DOMContentLoaded", () => {
    const aviso = document.querySelector("[data-aviso-cookies]");
    if (!aviso || leer()) return;
    aviso.hidden = false;
    aviso.querySelector("[data-aviso-cookies-aceptar]")?.addEventListener("click", () => {
        try {
            localStorage.setItem(CLAVE, new Date().toISOString());
        } catch {
            /* sin almacenamiento: se oculta solo en esta visita */
        }
        aviso.hidden = true;
    });
});
