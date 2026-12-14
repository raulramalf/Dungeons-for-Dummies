/* Filas de rasgos que se añaden y quitan en los formularios de homebrew. */
let siguiente = Date.now();

document.addEventListener("click", (e) => {
    const anadir = e.target.closest("[data-anadir-rasgo]");
    if (anadir) {
        const caja = anadir.closest("[data-rasgos]");
        const html = caja.querySelector("template").innerHTML.replaceAll("__i__", siguiente++);
        caja.querySelector("[data-filas]").insertAdjacentHTML("beforeend", html);
        return;
    }
    e.target.closest("[data-quitar-rasgo]")?.closest("[data-rasgo]").remove();
});
