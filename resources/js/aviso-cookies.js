/* Aviso de cookies: se muestra hasta que el usuario lo acepta o lo rechaza. */
const CLAVE = "aviso-cookies";
const CLAVE_ANTIGUA = "aviso-cookies-aceptado";

function leer() {
    try {
        return localStorage.getItem(CLAVE) ?? (localStorage.getItem(CLAVE_ANTIGUA) ? "aceptado" : null);
    } catch {
        return null;
    }
}

document.addEventListener("DOMContentLoaded", () => {
    const aviso = document.querySelector("[data-aviso-cookies]");
    if (!aviso || leer()) return;
    aviso.hidden = false;
    aviso.querySelectorAll("[data-aviso-cookies-respuesta]").forEach((boton) => {
        boton.addEventListener("click", () => {
            try {
                // «aceptado» o «rechazado»: solo se recuerda la respuesta para no volver a preguntar
                localStorage.setItem(CLAVE, boton.dataset.avisoCookiesRespuesta);
            } catch {
                /* sin almacenamiento: se oculta solo en esta visita */
            }
            aviso.hidden = true;
        });
    });
});
