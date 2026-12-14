/* ============================================================================
   PÁGINA: COMBATE
   Iniciativa, turnos, puntos de golpe y estados. Se guarda en localStorage.
   ============================================================================ */
const $ = (id) => document.getElementById(id);
const datos = JSON.parse($("co-datos").textContent);
const CLAVE = `combate-${$("combate").dataset.usuario}`;
const ESTADOS = ["Agarrado", "Asustado", "Aturdido", "Cegado", "Concentrado", "Derribado", "Ensordecido", "Envenenado", "Hechizado", "Inconsciente", "Paralizado", "Restringido"];

const vacio = () => ({ lista: [], turno: null, ronda: 0, siguiente: 1 });
let combate = vacio();
try {
    combate = JSON.parse(localStorage.getItem(CLAVE)) ?? combate;
} catch { /* sin almacenamiento o dato corrupto: se empieza de cero */ }

const guardar = () => {
    try { localStorage.setItem(CLAVE, JSON.stringify(combate)); } catch { /* modo privado */ }
};

// Nombre libre: «Goblin», «Goblin 2», «Goblin 3»…
function nombreLibre(base) {
    const usados = new Set(combate.lista.map((c) => c.nombre));
    let nombre = base;
    for (let n = 2; usados.has(nombre); n++) nombre = `${base} ${n}`;
    return nombre;
}

function anadir({ nombre, mod = 0, pg = 0, pgMax = pg, ca = null, jugador = false }) {
    combate.lista.push({ id: combate.siguiente++, nombre: nombreLibre(nombre), mod, pg, pgMax, ca, jugador, ini: null, estados: [] });
}

const d20 = () => 1 + Math.floor(Math.random() * 20);
const ordenar = () => combate.lista.sort((a, b) => (b.ini ?? -99) - (a.ini ?? -99) || b.mod - a.mod);

// Tira por los enemigos sin iniciativa; la de los jugadores la escribe el DM
function tirar() {
    combate.lista.filter((c) => !c.jugador && c.ini === null).forEach((c) => (c.ini = d20() + c.mod));
    ordenar();
}

function pasarTurno() {
    if (!combate.lista.length) return;
    if (combate.turno === null) {
        tirar();
        combate.turno = combate.lista[0].id;
        combate.ronda = 1;
        return;
    }
    // Se saltan los enemigos caídos (los jugadores conservan turno: salvaciones de muerte)
    let i = combate.lista.findIndex((c) => c.id === combate.turno);
    for (let paso = 0; paso < combate.lista.length; paso++) {
        i = (i + 1) % combate.lista.length;
        if (i === 0) combate.ronda++;
        const c = combate.lista[i];
        if (c.jugador || c.pg > 0) break;
    }
    combate.turno = combate.lista[i].id;
}

function el(etiqueta, clase, texto) {
    const nodo = document.createElement(etiqueta);
    if (clase) nodo.className = clase;
    if (texto !== undefined) nodo.textContent = texto;
    return nodo;
}

function boton(texto, accion, clase = "btn btn-secundario btn-sm") {
    const b = el("button", clase, texto);
    b.type = "button";
    b.dataset.accion = accion;
    return b;
}

function campo(clase, valor, etiqueta) {
    const i = el("input", `control co-num ${clase}`);
    i.type = "number";
    i.value = valor ?? "";
    i.setAttribute("aria-label", etiqueta);
    return i;
}

function fila(c) {
    const li = el("li", "co-fila");
    li.dataset.id = c.id;
    if (c.id === combate.turno) { li.classList.add("co-turno"); li.setAttribute("aria-current", "true"); }
    if (c.pg <= 0) li.classList.add("co-caido");

    const quien = el("div", "co-quien");
    quien.append(
        el("strong", "", c.nombre),
        el("span", "co-meta", `${c.jugador ? "Jugador" : "Enemigo"}${c.ca ? ` · CA ${c.ca}` : ""}${c.pg <= 0 ? " · Caído" : ""}`),
    );

    const vida = el("div", "co-vida");
    const cantidad = campo("co-cant", "", `Cantidad de daño o curación a ${c.nombre}`);
    cantidad.min = 0;
    vida.append(el("span", "co-pg", `${c.pg}/${c.pgMax} PG`), cantidad, boton("Daño", "dano"), boton("Curar", "curar"));

    const estados = el("div", "co-estados");
    c.estados.forEach((e) => {
        const chip = boton(`${e} ×`, "quitar-estado", "co-chip");
        chip.dataset.estado = e;
        estados.append(chip);
    });
    const selector = el("select", "control co-estado-nuevo");
    selector.setAttribute("aria-label", `Añadir estado a ${c.nombre}`);
    selector.append(new Option("+ Estado", ""), ...ESTADOS.filter((e) => !c.estados.includes(e)).map((e) => new Option(e, e)));
    estados.append(selector);

    const ini = campo("co-ini", c.ini, `Iniciativa de ${c.nombre}`);
    ini.placeholder = "Ini";
    li.append(ini, quien, vida, estados, boton("Quitar", "quitar"));
    return li;
}

function pintar() {
    $("co-lista").replaceChildren(...combate.lista.map(fila));
    $("co-estado").textContent = combate.turno === null
        ? (combate.lista.length ? `${combate.lista.length} combatientes` : "Sin combatientes")
        : `Ronda ${combate.ronda}`;
    document.querySelector('[data-accion="turno"]').textContent = combate.turno === null ? "Empezar" : "Siguiente turno";
    guardar();
}

$("combate").addEventListener("submit", (e) => {
    const tipo = e.target.dataset.anadir;
    if (!tipo) return;
    e.preventDefault();
    if (tipo === "carpeta") {
        const dentro = datos.enemigos.filter((x) => String(x.carpeta) === $("co-carpeta").value);
        dentro.forEach(anadir);
    } else if (tipo === "enemigo") {
        const enemigo = datos.enemigos.find((x) => String(x.id) === $("co-enemigo").value);
        const n = Math.min(20, Math.max(1, parseInt($("co-cantidad").value, 10) || 1));
        for (let i = 0; i < n; i++) anadir(enemigo);
    } else if (tipo === "campana") {
        const campana = datos.campanas.find((x) => String(x.id) === $("co-campana").value);
        campana.personajes
            .filter((p) => !combate.lista.some((c) => c.jugador && c.nombre === p.nombre))
            .forEach((p) => anadir({ ...p, jugador: true }));
    } else {
        anadir({ nombre: $("co-nombre").value.trim() || "Combatiente", pg: parseInt($("co-pg").value, 10) || 1, jugador: $("co-jugador").checked });
        e.target.reset();
    }
    pintar();
});

$("combate").addEventListener("click", (e) => {
    const b = e.target.closest("button[data-accion]");
    if (!b) return;
    const li = b.closest(".co-fila");
    const c = li && combate.lista.find((x) => x.id === Number(li.dataset.id));
    const accion = b.dataset.accion;

    if (accion === "tirar") tirar();
    if (accion === "turno") pasarTurno();
    if (accion === "vaciar") {
        if (!confirm("¿Vaciar el combate actual?")) return;
        combate = vacio();
    }
    if (accion === "dano" || accion === "curar") {
        const n = Math.abs(parseInt(li.querySelector(".co-cant").value, 10));
        if (!n) return;
        c.pg = accion === "dano" ? Math.max(0, c.pg - n) : Math.min(c.pgMax, c.pg + n);
    }
    if (accion === "quitar-estado") c.estados = c.estados.filter((x) => x !== b.dataset.estado);
    if (accion === "quitar") {
        if (combate.turno === c.id) pasarTurno();
        combate.lista = combate.lista.filter((x) => x.id !== c.id);
        if (!combate.lista.length) combate = vacio();
    }
    pintar();
});

$("combate").addEventListener("change", (e) => {
    const li = e.target.closest(".co-fila");
    if (!li) return;
    const c = combate.lista.find((x) => x.id === Number(li.dataset.id));
    if (e.target.matches(".co-ini")) {
        c.ini = e.target.value === "" ? null : Number(e.target.value);
        ordenar();
    } else if (e.target.matches(".co-estado-nuevo") && e.target.value) {
        c.estados.push(e.target.value);
    } else {
        return;
    }
    pintar();
});

// Llegando desde «Empezar combate» de una carpeta: se añade sola si no había combate
const desde = new URLSearchParams(location.search).get("carpeta");
if (desde && !combate.lista.length) datos.enemigos.filter((x) => String(x.carpeta) === desde).forEach(anadir);

pintar();
