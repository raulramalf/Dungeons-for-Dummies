/* ============================================================================
   PÁGINA: DETALLE DE CAMPAÑA
   Modales de edición y ficha resumida de un personaje.

   SEGURIDAD: los datos de la ficha (rasgos, vínculos, equipo, alineamiento…) los
   escribe OTRO usuario. Antes se interpolaban con innerHTML sin escapar, lo que
   permitía ejecutar código en el navegador del DM al abrir su ficha. Ahora todo
   valor dinámico pasa por esc() o por textContent.
   ============================================================================ */
import { abrirModal } from "../modal.js";
import { toast } from "../ui.js";

const campanaId = document.getElementById("campana-datos")?.dataset.campanaId;

/** Escapa texto para insertarlo dentro de HTML construido como cadena. */
const esc = (t) =>
    String(t ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);

const $ = (id) => document.getElementById(id);
const signo = (n) => (n >= 0 ? "+" : "") + n;

/* ----- Editar sesión / nota: los datos viajan en data-* del botón (Blade los escapa) ----- */
function editarSesion(d) {
    $("form-editar-sesion").action = `/campanyas/${campanaId}/sesiones/${d.id}`;
    $("edit-titulo").value = d.titulo;
    $("edit-numero").value = d.numero;
    $("edit-fecha").value = d.fecha || "";
    $("edit-fecha").dispatchEvent(new Event("change")); // refresca el selector de fecha
    $("edit-hora").value = d.hora || "";
    $("edit-resumen").value = d.resumen || "";
    $("edit-duracion").value = d.duracion || "";
    abrirModal("modal-editar-sesion");
}

function editarNota(d) {
    $("form-editar-nota").action = `/campanyas/${campanaId}/notas/${d.id}`;
    $("edit-nota-titulo").value = d.titulo;
    $("edit-nota-contenido").value = d.contenido;
    $("edit-nota-visible").checked = d.visible === "true";
    abrirModal("modal-editar-nota");
}

/* ----- Modo Ver / Editar (solo DM) -----
   En «Ver» todo lo marcado con data-solo-editar se oculta por CSS, de modo que no hay
   forma de modificar nada por error. El modo se recuerda por campaña durante la sesión. */
const raiz = document.querySelector("[data-cd-raiz]");
if (raiz) {
    const clave = `cd-modo-${campanaId}`;
    const poner = (modo) => {
        raiz.dataset.modo = modo;
        document.body.dataset.cdModo = modo; // los modales viven fuera de .cd
        document.querySelectorAll("[data-modo-btn]").forEach((b) =>
            b.setAttribute("aria-pressed", String(b.dataset.modoBtn === modo)),
        );
        try { sessionStorage.setItem(clave, modo); } catch {}
    };
    let inicial = "ver";
    try { inicial = sessionStorage.getItem(clave) === "editar" ? "editar" : "ver"; } catch {}
    poner(inicial);
    document.addEventListener("click", (e) => {
        const b = e.target.closest("[data-modo-btn]");
        if (b) poner(b.dataset.modoBtn);
    });
}

/* ----- Carpetas de enemigos: recordar cuáles están abiertas al recargar ----- */
const claveCarpetas = `cd-carpetas-${campanaId}`;
let abiertas = [];
try { abiertas = JSON.parse(sessionStorage.getItem(claveCarpetas)) || []; } catch {}
for (const carpeta of document.querySelectorAll("details[data-carpeta]")) {
    carpeta.open = abiertas.includes(carpeta.dataset.carpeta);
    carpeta.addEventListener("toggle", () => {
        abiertas = [...document.querySelectorAll("details[data-carpeta][open]")].map((d) => d.dataset.carpeta);
        try { sessionStorage.setItem(claveCarpetas, JSON.stringify(abiertas)); } catch {}
    });
}

/* ----- Ver una sesión completa (solo lectura) ----- */
let sesionVista = null;
function verSesion(d) {
    sesionVista = d;
    $("vs-titulo").textContent = `Sesión ${d.numero}: ${d.titulo}`;
    const fin = d.finalizada === "1";
    const estado = $("vs-estado");
    estado.textContent = fin ? "Finalizada" : "Planificada";
    estado.className = `vs-estado ${fin ? "vs-estado--fin" : "vs-estado--plan"}`;
    $("vs-meta").textContent = [d.fechaTexto, d.hora, d.duracion ? `${d.duracion} min` : ""].filter(Boolean).join(" · ");
    $("vs-resumen").textContent = d.resumen || "Esta sesión aún no tiene resumen.";
    abrirModal("modal-ver-sesion");
}

/* ----- Ficha resumida de un personaje ----- */
async function verPersonaje(id) {
    abrirModal("modal-personaje");
    $("modal-p-nombre").textContent = "Cargando…";

    let p;
    try {
        const res = await fetch(`/personajes/${id}/json?campana_id=${encodeURIComponent(campanaId)}`, {
            headers: { Accept: "application/json" },
        });
        if (!res.ok) throw new Error();
        p = await res.json();
    } catch {
        $("modal-p-nombre").textContent = "No se pudo cargar la ficha";
        return toast("No se pudo cargar la ficha del personaje.", "error");
    }

    const avatar = $("modal-p-avatar");
    avatar.src = p.avatar_url;
    avatar.alt = p.nombre;

    $("modal-p-nombre").textContent = p.nombre;
    $("modal-p-subtitulo").textContent = [p.raza, p.clase, p.subclase].filter(Boolean).join(" · ");

    $("modal-p-badges").innerHTML =
        `<span class="pjm-badge pjm-badge--nivel">Nivel ${esc(p.nivel)}</span>` +
        (p.alineamiento ? `<span class="pjm-badge">${esc(p.alineamiento)}</span>` : "") +
        (p.trasfondo ? `<span class="pjm-badge">${esc(p.trasfondo)}</span>` : "");

    const etiquetas = ["FUE", "DES", "CON", "INT", "SAB", "CAR"];
    const valores = [p.fuerza, p.destreza, p.constitucion, p.inteligencia, p.sabiduria, p.carisma];
    $("modal-p-stats").innerHTML = etiquetas
        .map((e, i) => {
            const mod = Math.floor((valores[i] - 10) / 2);
            return `<div class="pjm-stat"><span class="pjm-stat-et">${e}</span><span class="pjm-stat-val">${esc(valores[i])}</span><span class="pjm-stat-mod">${signo(mod)}</span></div>`;
        })
        .join("");

    $("modal-p-pg").textContent = `${p.pg_actuales ?? "?"}/${p.pg_maximos ?? "?"}`;
    $("modal-p-ca").textContent = p.clase_de_armadura ?? "—";
    $("modal-p-vel").textContent = `${String(p.velocidad ?? 9).replace(".", ",")} m`;
    $("modal-p-pb").textContent = `+${p.bonus_competencia ?? 2}`;
    $("modal-p-ini").textContent = p.iniciativa !== null && p.iniciativa !== undefined ? signo(p.iniciativa) : "—";

    $("modal-p-historia-sec").hidden = !p.historia;
    if (p.historia) $("modal-p-historia").textContent = p.historia;

    const rasgos = [
        ["Rasgos", p.rasgos_personalidad],
        ["Ideales", p.ideales],
        ["Vínculos", p.vinculos],
        ["Defectos", p.defectos],
    ].filter(([, v]) => v);
    $("modal-p-personalidad-sec").hidden = rasgos.length === 0;
    $("modal-p-personalidad").innerHTML = rasgos
        .map(([et, v]) => `<div class="pjm-rasgo"><span class="pjm-rasgo-et">${esc(et)}</span><span class="pjm-rasgo-txt">${esc(v)}</span></div>`)
        .join("");

    const equipo = p.equipo ?? [];
    $("modal-p-equipo-sec").hidden = equipo.length === 0;
    $("modal-p-equipo").innerHTML = equipo
        .map(
            (e) =>
                `<div class="pjm-equipo"><span class="pjm-equipo-nombre">${esc(e.nombre)}${e.equipado ? ' <span class="pjm-equipado">✓</span>' : ""}</span>` +
                `<div class="pjm-equipo-tipo">${esc(e.tipo)}${e.cantidad > 1 ? ` ×${esc(e.cantidad)}` : ""}</div></div>`,
        )
        .join("");
}

/* ----- Un único listener de clic ----- */
document.addEventListener("click", (e) => {
    const ver = e.target.closest("[data-ver-sesion]");
    if (ver) return verSesion(ver.dataset);

    if (e.target.closest("#vs-editar") && sesionVista) {
        document.getElementById("modal-ver-sesion").close();
        return editarSesion(sesionVista);
    }

    const sesion = e.target.closest("[data-editar-sesion]");
    if (sesion) return editarSesion(sesion.dataset);

    const nota = e.target.closest("[data-editar-nota]");
    if (nota) return editarNota(nota.dataset);

    const pj = e.target.closest("[data-ver-personaje]");
    if (pj) verPersonaje(pj.dataset.verPersonaje);
});
