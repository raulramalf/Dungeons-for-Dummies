/* Carpetas del gremio: la abierta va en la URL (#carpeta-ID). Mover personajes
   (arrastrando, con el botón o varios a la vez) envía un formulario y recarga. */
import { abrirModal } from "../modal.js";
import "../color-carpeta.js";

const $ = (id) => document.getElementById(id);
const contenedor = document.querySelector(".contenedor");
const vistas = [...document.querySelectorAll(".pj-vista")];

let seleccionando = false;
let arrastrada = null;
let porMover = [];
const seleccionadas = () => [...document.querySelectorAll(".pj-card.en-seleccionada")];
const carpetaDe = (t) => t.dataset.carpeta;

function contar() {
    const n = seleccionadas().length;
    $("pj-n-seleccion").textContent = `${n} ${n === 1 ? "seleccionado" : "seleccionados"}`;
    document.querySelector("[data-mover-seleccion]").disabled = n === 0;
}

function modoSeleccion(activo) {
    seleccionando = activo;
    seleccionadas().forEach((t) => t.classList.remove("en-seleccionada"));
    contenedor.classList.toggle("pj-seleccionando", activo);
    $("pj-barra-seleccion").hidden = !activo;
    document.querySelector("[data-seleccionar]")?.setAttribute("aria-pressed", String(activo));
    contar();
}

// Sin carpetas no hay nada que mostrar u ocultar
function aplicar() {
    if (!$("pj-carpetas")) return;
    const id = location.hash.match(/^#carpeta-(\d+)$/)?.[1] ?? "";
    const abierta = vistas.some((v) => v.dataset.vista === id) ? id : "";
    vistas.forEach((v) => (v.hidden = v.dataset.vista !== abierta));
    $("pj-carpetas").hidden = abierta !== "";
    contenedor.classList.toggle("pj-en-carpeta", abierta !== "");
    if (seleccionando) modoSeleccion(false);
}

function abrirMover(tarjetas) {
    porMover = tarjetas;
    const origenes = new Set(tarjetas.map(carpetaDe));
    $("mover-t").textContent = tarjetas.length === 1 ? `Mover a ${tarjetas[0].dataset.nombre}` : `Mover ${tarjetas.length} personajes`;
    document.querySelectorAll("[data-destino]").forEach((b) => (b.disabled = origenes.size === 1 && origenes.has(b.dataset.destino)));
    abrirModal("modal-mover");
}

function mover(tarjetas, destino) {
    const form = $("form-mover");
    form.querySelectorAll('[name="ids[]"]').forEach((i) => i.remove());
    for (const t of tarjetas) form.append(Object.assign(document.createElement("input"), { type: "hidden", name: "ids[]", value: t.dataset.id }));
    form.elements.carpeta_id.value = destino;
    form.requestSubmit();
}

const limpiar = () => document.querySelectorAll(".en-soltar-aqui").forEach((z) => z.classList.remove("en-soltar-aqui"));
// Solo es destino válido una carpeta distinta de la que ya contiene la tarjeta
const zonaDe = (e) => {
    const zona = arrastrada && e.target.closest?.("[data-soltar]");
    return zona && zona.dataset.soltar !== carpetaDe(arrastrada) ? zona : null;
};

document.addEventListener("dragstart", (e) => {
    arrastrada = e.target.closest?.('.pj-card[draggable="true"]') ?? null;
    if (!arrastrada) return;
    e.dataTransfer.effectAllowed = "move";
    e.dataTransfer.setData("text/plain", arrastrada.dataset.nombre);
    arrastrada.classList.add("en-arrastrando");
});
document.addEventListener("dragover", (e) => {
    const zona = zonaDe(e);
    limpiar();
    if (!zona) return;
    e.preventDefault();
    zona.classList.add("en-soltar-aqui");
});
document.addEventListener("drop", (e) => {
    const zona = zonaDe(e);
    if (!zona) return;
    e.preventDefault();
    mover(arrastrada.classList.contains("en-seleccionada") ? seleccionadas() : [arrastrada], zona.dataset.soltar);
});
document.addEventListener("dragend", () => {
    arrastrada?.classList.remove("en-arrastrando");
    arrastrada = null;
    limpiar();
});

document.addEventListener("click", (e) => {
    if (e.target.closest("[data-seleccionar]")) return modoSeleccion(!seleccionando);
    if (e.target.closest("[data-mover-seleccion]")) return abrirMover(seleccionadas());
    const destino = e.target.closest("[data-destino]");
    if (destino) {
        destino.closest("dialog").close();
        return mover(porMover, destino.dataset.destino);
    }
    // En modo selección, pulsar una tarjeta la marca en vez de abrirla
    const tarjeta = e.target.closest(".pj-card");
    if (tarjeta && seleccionando) {
        e.preventDefault();
        tarjeta.classList.toggle("en-seleccionada");
        return contar();
    }
    // Desde el carrusel se mueve el mismo personaje que su tarjeta de la cuadrícula
    const boton = e.target.closest("[data-mover]");
    if (boton) return abrirMover([document.querySelector(`.pj-card[data-id="${boton.dataset.mover}"]`)]);
    const editar = e.target.closest("[data-editar-carpeta]");
    if (editar) {
        const d = editar.dataset;
        const form = $("form-editar-carpeta");
        form.action = `/personajes/carpetas/${d.id}`;
        $("ec-nombre").value = d.nombre;
        const propio = (d.color || "").startsWith("#");
        const color = form.querySelector(`input[name="color"][value="${propio ? "otro" : d.color || ""}"]`);
        if (color) color.checked = true;
        form.querySelector("[data-color-hex]").value = form.querySelector("[data-color-selector]").value = propio ? d.color : "#fbcb1c";
        abrirModal("modal-editar-carpeta");
    }
}, true);

// Tras mover, editar o borrar, el servidor redirige: conservar el # deja abierta la misma carpeta
document.addEventListener("submit", (e) => {
    if (location.hash) e.target.action = e.target.action.split("#")[0] + location.hash;
}, true);

window.addEventListener("hashchange", aplicar);
aplicar();
