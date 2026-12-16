/* ============================================================================
   PÁGINA: BESTIARIO
   · Carpetas (vista interior y arrastrar), búsqueda, orden y filtro "solo boss".
   · Abrir un enemigo: pide /enemigos/{id} (JSON) y rellena el modal de edición.
   · Vista previa de la imagen elegida.
   Todo con delegación de eventos y sin handlers inline.
   ============================================================================ */
import { abrirModal } from "../modal.js";
import { toast } from "../ui.js";

const $ = (id) => document.getElementById(id);

/* ----- Carpetas: vista, búsqueda, orden y filtro ----- */
const estado = { texto: "", soloBoss: false, orden: null, asc: true };
const vistas = [...document.querySelectorAll(".en-vista")];
const norm = (t) => t.toLowerCase().normalize("NFD").replace(/\p{Diacritic}/gu, "");

// La carpeta abierta va en la URL (#carpeta-ID): funciona «atrás» y sobrevive a recargar
function carpetaAbierta() {
    const id = location.hash.match(/^#carpeta-(\d+)$/)?.[1] ?? "";
    return vistas.some((v) => v.dataset.vista === id) ? id : "";
}

function aplicar() {
    if (!vistas.length) return;
    const abierta = carpetaAbierta();
    const texto = norm(estado.texto.trim());
    const filtrando = texto !== "" || estado.soloBoss;
    let visibles = 0;

    for (const vista of vistas) {
        const ul = vista.querySelector(".en-grid");
        const tarjetas = [...ul.children];
        let aqui = 0;
        for (const t of tarjetas) {
            t.hidden = !(norm(t.dataset.nombre).includes(texto) && (!estado.soloBoss || t.dataset.boss === "1"));
            if (!t.hidden) aqui++;
        }
        // Los boss siempre primero; dentro de cada grupo, por el orden elegido (por nombre si no hay)
        const dir = estado.asc ? 1 : -1;
        tarjetas
            .sort(
                (a, b) =>
                    b.dataset.boss - a.dataset.boss ||
                    (estado.orden === "cr" ? (parseFloat(a.dataset.cr) - parseFloat(b.dataset.cr)) * dir : 0) ||
                    a.dataset.nombre.localeCompare(b.dataset.nombre, "es", { numeric: true }) * (estado.orden === "nombre" ? dir : 1),
            )
            .forEach((t) => ul.append(t));

        // Buscando desde la raíz se muestran resultados de todas las carpetas
        const esRaiz = vista.dataset.vista === "";
        vista.hidden = abierta ? vista.dataset.vista !== abierta : filtrando ? aqui === 0 : !esRaiz;
        if (!vista.hidden) visibles += aqui;

        const vacia = vista.querySelector("[data-vacia]");
        if (vacia) vacia.hidden = filtrando || tarjetas.length > 0;
    }

    const carpetas = $("en-carpetas");
    const total = carpetas.children.length;
    carpetas.hidden = abierta !== "" || filtrando || total === 0;
    $("en-sin-resultados").hidden = !filtrando || visibles > 0;

    document.querySelectorAll("[data-orden]").forEach((b) => {
        const activo = b.dataset.orden === estado.orden;
        b.setAttribute("aria-pressed", String(activo));
        b.querySelector("[data-flecha]").textContent = activo ? (estado.asc ? "↑" : "↓") : "↕";
    });
    document.querySelector("[data-solo-boss]")?.setAttribute("aria-pressed", String(estado.soloBoss));
}

// Contador y miniaturas de cada carpeta, a partir de las tarjetas que contiene
function pintarCarpetas() {
    for (const hueco of document.querySelectorAll("[data-miniaturas]")) {
        const id = hueco.dataset.miniaturas;
        const tarjetas = [...document.querySelectorAll(`.en-vista[data-vista="${id}"] .en-card`)];
        document.querySelector(`[data-n="${id}"]`).textContent = tarjetas.length;
        hueco.replaceChildren(
            ...tarjetas.slice(0, 3).map((t) => {
                const papel = document.createElement("span");
                const img = t.querySelector(".en-media img");
                if (img) papel.style.backgroundImage = `url("${img.getAttribute("src")}")`;
                return papel;
            }),
        );
    }
}

$("buscador")?.addEventListener("input", (e) => {
    estado.texto = e.target.value;
    aplicar();
});
window.addEventListener("hashchange", aplicar);
pintarCarpetas();
aplicar();

/* ----- Mover enemigos (arrastrando, con el botón o varios a la vez) ----- */
let seleccionando = false;
let arrastrada = null;
let porMover = [];
const seleccionadas = () => [...document.querySelectorAll(".en-card.en-seleccionada")];
const vistaDe = (t) => t.closest(".en-vista").dataset.vista;

function contarSeleccion() {
    const n = seleccionadas().length;
    $("en-n-seleccion").textContent = `${n} ${n === 1 ? "seleccionado" : "seleccionados"}`;
    document.querySelector("[data-mover-seleccion]").disabled = n === 0;
}

function modoSeleccion(activo) {
    seleccionando = activo;
    seleccionadas().forEach((t) => t.classList.remove("en-seleccionada"));
    $("en-barra-seleccion").hidden = !activo;
    document.querySelector(".en-filtros [data-seleccionar]")?.setAttribute("aria-pressed", String(activo));
    contarSeleccion();
}
window.addEventListener("hashchange", () => seleccionando && modoSeleccion(false));

function abrirMover(tarjetas) {
    porMover = tarjetas;
    const origenes = new Set(tarjetas.map(vistaDe));
    $("mover-t").textContent = tarjetas.length === 1 ? `Mover a ${tarjetas[0].dataset.nombre}` : `Mover ${tarjetas.length} enemigos`;
    document.querySelectorAll("[data-destino]").forEach((b) => (b.disabled = origenes.size === 1 && origenes.has(b.dataset.destino)));
    abrirModal("modal-mover");
}

async function mover(tarjetas, destino) {
    const pendientes = tarjetas.filter((t) => vistaDe(t) !== destino);
    if (!pendientes.length) return;
    try {
        const res = await fetch("/enemigos/mover", {
            method: "PATCH",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ ids: pendientes.map((t) => t.dataset.id), carpeta_id: destino || null }),
        });
        if (!res.ok) throw new Error();
    } catch {
        return toast("No se pudo mover. Recarga la página e inténtalo de nuevo.", "error");
    }
    const lista = document.querySelector(`.en-vista[data-vista="${destino}"] .en-grid`);
    lista.append(...pendientes);
    const que = pendientes.length === 1 ? pendientes[0].dataset.nombre : `${pendientes.length} enemigos`;
    if (seleccionando) modoSeleccion(false);
    aplicar();
    pintarCarpetas();
    toast(`${que} → ${document.querySelector(`[data-destino="${destino}"]`).textContent.trim()}`);
}

const limpiar = () => document.querySelectorAll(".en-soltar-aqui").forEach((z) => z.classList.remove("en-soltar-aqui"));

// Solo es destino válido una carpeta distinta de la que ya contiene la tarjeta
function zonaDe(e) {
    const zona = arrastrada && e.target.closest?.("[data-soltar]");
    return zona && zona.dataset.soltar !== arrastrada.closest(".en-vista").dataset.vista ? zona : null;
}

document.addEventListener("dragstart", (e) => {
    arrastrada = e.target.closest?.(".en-card") ?? null;
    if (!arrastrada) return;
    e.dataTransfer.effectAllowed = "move";
    e.dataTransfer.setData("text/plain", arrastrada.dataset.nombre);
    arrastrada.classList.add("en-arrastrando");
});
document.addEventListener("dragover", (e) => {
    const zona = zonaDe(e);
    if (!zona) return limpiar();
    e.preventDefault();
    if (zona.classList.contains("en-soltar-aqui")) return;
    limpiar();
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
    const orden = e.target.closest("[data-orden]");
    if (orden) {
        // Mismo botón: alterna sentido. Otro botón: empieza ascendente.
        estado.asc = estado.orden === orden.dataset.orden ? !estado.asc : true;
        estado.orden = orden.dataset.orden;
        return aplicar();
    }
    if (e.target.closest("[data-solo-boss]")) {
        estado.soloBoss = !estado.soloBoss;
        return aplicar();
    }
    if (e.target.closest("[data-seleccionar]")) return modoSeleccion(!seleccionando);
    if (e.target.closest("[data-mover-seleccion]")) return abrirMover(seleccionadas());
    const boton = e.target.closest("[data-mover]");
    if (boton) return abrirMover([boton.closest(".en-card")]);
    const destino = e.target.closest("[data-destino]");
    if (destino) {
        destino.closest("dialog").close();
        return mover(porMover, destino.dataset.destino);
    }
    // Un enemigo nuevo se crea, por defecto, en la carpeta que estás viendo
    if (e.target.closest('[data-modal-abrir="modal-enemigo"]')) $("nuevo-carpeta").value = carpetaAbierta();
});

// Tras guardar o borrar, el servidor redirige: conservar el # deja abierta la misma carpeta
document.addEventListener("submit", (e) => {
    if (location.hash) e.target.action = e.target.action.split("#")[0] + location.hash;
}, true);

/* ----- Abrir un enemigo (modal de edición) ----- */
// id del campo del formulario (sin el prefijo "ver-") → clave del JSON
const CAMPOS = {
    nombre: "nombre", tipo: "tipo", "tamaño": "tamaño", alineamiento: "alineamiento",
    cr: "clase_de_desafio", xp: "puntos_de_experiencia", ca: "clase_de_armadura",
    "tipo-armadura": "tipo_armadura", pg: "puntos_de_golpe", velocidad: "velocidad",
    fuerza: "fuerza", destreza: "destreza", constitucion: "constitucion",
    inteligencia: "inteligencia", sabiduria: "sabiduria", carisma: "carisma",
    carpeta: "carpeta_id", descripcion: "descripcion", resistencias: "resistencias", inmunidades: "inmunidades_daño",
    sentidos: "sentidos", idiomas: "idiomas", acciones: "acciones", rasgos: "rasgos_especiales",
};

async function abrirEnemigo(id) {
    let e;
    try {
        const res = await fetch(`/enemigos/${encodeURIComponent(id)}`, { headers: { Accept: "application/json" } });
        if (!res.ok) throw new Error();
        e = await res.json();
    } catch {
        return toast("No se pudo cargar el enemigo. Inténtalo de nuevo.", "error");
    }

    $("ver-titulo").textContent = e.nombre;
    $("form-editar-enemigo").action = `/enemigos/${id}/update`;
    for (const [sufijo, clave] of Object.entries(CAMPOS)) {
        $(`ver-${sufijo}`).value = e[clave] ?? "";
    }
    $("ver-boss").checked = Number(e.es_boss) === 1;

    const preview = $("ver-imagen-preview");
    preview.closest("[data-encuadre]").hidden = !e.imagen_url;
    ponerEncuadre(preview.closest("[data-encuadre]"), e.encuadre);
    if (e.imagen_url) preview.src = e.imagen_url;
    document.querySelector("#modal-ver-enemigo [data-archivo-nombre]").textContent = "Seleccionar imagen…";
    $("ver-imagen").value = "";

    abrirModal("modal-ver-enemigo");
}

document.addEventListener("click", (e) => {
    const carpeta = e.target.closest("[data-editar-carpeta]");
    if (carpeta) {
        const d = carpeta.dataset;
        $("form-editar-carpeta").action = `/enemigos/carpetas/${d.id}`;
        $("ec-nombre").value = d.nombre;
        $("ec-boss").value = d.boss || "";
        const propio = (d.color || "").startsWith("#");
        const color = document.querySelector(`#form-editar-carpeta input[name="color"][value="${propio ? "otro" : d.color || ""}"]`);
        if (color) color.checked = true;
        const caja = $("form-editar-carpeta").querySelector(".en-colores");
        caja.querySelector("[data-color-hex]").value = caja.querySelector("[data-color-selector]").value = propio ? d.color : "#fbcb1c";
        return abrirModal("modal-editar-carpeta");
    }
    const abrir = e.target.closest("[data-enemigo]");
    if (abrir && seleccionando) {
        abrir.closest(".en-card").classList.toggle("en-seleccionada");
        return contarSeleccion();
    }
    if (abrir) abrirEnemigo(abrir.dataset.enemigo);
});

/* ----- Color propio de la carpeta: el selector y el código van a la par ----- */
document.addEventListener("input", (e) => {
    const caja = e.target.closest(".en-colores");
    if (!caja || !e.target.matches("[data-color-selector], [data-color-hex]")) return;
    const hex = caja.querySelector("[data-color-hex]");
    if (e.target === hex) {
        // Admite pegar el código sin «#»
        const valor = hex.value.trim().replace(/^#?/, "#");
        if (!/^#[0-9a-f]{6}$/i.test(valor)) return;
        hex.value = caja.querySelector("[data-color-selector]").value = valor.toLowerCase();
    } else {
        hex.value = e.target.value;
    }
    caja.querySelector('input[value="otro"]').checked = true;
});

/* ----- Encuadre de la imagen: arrastrar para mover, deslizador para ampliar ----- */
const ENCUADRE = { x: 50, y: 20, zoom: 100 };
const entre = (n) => Math.min(100, Math.max(0, n));

function ponerEncuadre(caja, valores) {
    const { x, y, zoom } = { ...ENCUADRE, ...valores };
    for (const [clave, valor] of Object.entries({ x, y, zoom })) caja.querySelector(`[name="encuadre[${clave}]"]`).value = Math.round(valor);
    const estilo = caja.querySelector("img").style;
    estilo.objectPosition = estilo.transformOrigin = `${x}% ${y}%`;
    estilo.transform = `scale(${zoom / 100})`;
}

const leerEncuadre = (caja) =>
    Object.fromEntries(["x", "y", "zoom"].map((c) => [c, Number(caja.querySelector(`[name="encuadre[${c}]"]`).value)]));

document.addEventListener("input", (e) => {
    const caja = e.target.closest("[data-encuadre]");
    if (caja) ponerEncuadre(caja, leerEncuadre(caja));
});

let arrastre = null;
document.addEventListener("pointerdown", (e) => {
    const marco = e.target.closest("[data-encuadre-marco]");
    if (!marco) return;
    e.preventDefault();
    marco.setPointerCapture(e.pointerId);
    const caja = marco.closest("[data-encuadre]");
    arrastre = { marco, caja, x0: e.clientX, y0: e.clientY, ...leerEncuadre(caja) };
});

document.addEventListener("pointermove", (e) => {
    if (!arrastre) return;
    const { marco, caja, x0, y0, x, y, zoom } = arrastre;
    const img = marco.querySelector("img");
    // Cuánto sobra de imagen en cada eje: lo que recorta «cover» más lo que añade el zoom
    const escala = Math.max(marco.clientWidth / img.naturalWidth, marco.clientHeight / img.naturalHeight) || 1;
    const sobraX = img.naturalWidth * escala * (zoom / 100) - marco.clientWidth;
    const sobraY = img.naturalHeight * escala * (zoom / 100) - marco.clientHeight;
    ponerEncuadre(caja, {
        x: sobraX > 1 ? entre(x - ((e.clientX - x0) / sobraX) * 100) : x,
        y: sobraY > 1 ? entre(y - ((e.clientY - y0) / sobraY) * 100) : y,
        zoom,
    });
});

for (const fin of ["pointerup", "pointercancel"]) document.addEventListener(fin, () => (arrastre = null));

document.addEventListener("keydown", (e) => {
    const marco = e.target.closest?.("[data-encuadre-marco]");
    const paso = { ArrowLeft: [-5, 0], ArrowRight: [5, 0], ArrowUp: [0, -5], ArrowDown: [0, 5] }[e.key];
    if (!marco || !paso) return;
    e.preventDefault();
    const caja = marco.closest("[data-encuadre]");
    const actual = leerEncuadre(caja);
    ponerEncuadre(caja, { ...actual, x: entre(actual.x + paso[0]), y: entre(actual.y + paso[1]) });
});

/* ----- Vista previa de la imagen seleccionada ----- */
document.addEventListener("change", (e) => {
    const input = e.target.closest("input[data-archivo-preview]");
    if (!input) return;
    const archivo = input.files[0];
    input.closest(".campo").querySelector("[data-archivo-nombre]").textContent = archivo?.name || "Seleccionar imagen…";

    const preview = $(input.dataset.archivoPreview);
    if (archivo && preview) {
        preview.src = URL.createObjectURL(archivo);
        preview.closest("[data-encuadre]").hidden = false;
        ponerEncuadre(preview.closest("[data-encuadre]")); // imagen nueva: encuadre de partida
    }
});

/* ----- Plantillas de monstruos (formulario de nuevo enemigo) ----- */
$("plantilla")?.addEventListener("change", (e) => {
    const plantilla = JSON.parse($("plantillas").textContent)[e.target.value];
    const formulario = e.target.closest("form");
    if (!plantilla) return formulario.reset();
    for (const [sufijo, clave] of Object.entries(CAMPOS)) {
        const campo = $(`nuevo-${sufijo}`);
        if (campo && clave in plantilla) campo.value = plantilla[clave];
    }
});
