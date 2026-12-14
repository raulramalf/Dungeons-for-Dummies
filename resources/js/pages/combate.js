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

function anadir({ nombre, mod = 0, pg = 0, pgMax = pg, ca = null, jugador = false, img = null, boss = false }) {
    combate.lista.push({ id: combate.siguiente++, nombre: nombreLibre(nombre), mod, pg, pgMax, ca, jugador, img, boss, ini: null, estados: [] });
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
    const i = el("input", `control ${clase}`);
    i.type = "number";
    i.value = valor ?? "";
    i.setAttribute("aria-label", etiqueta);
    return i;
}

const ICONOS = { Agarrado: "✊", Asustado: "😱", Aturdido: "💫", Cegado: "🙈", Concentrado: "🧠", Derribado: "⤵️", Ensordecido: "🙉", Envenenado: "🤢", Hechizado: "💗", Inconsciente: "💤", Paralizado: "⚡", Restringido: "⛓️" };

function retrato(c) {
    const marco = el("span", `co-retrato ${c.jugador ? "co-retrato--jugador" : ""} ${c.boss ? "co-retrato--boss" : ""}`);
    const inicial = () => marco.replaceChildren(c.nombre.charAt(0).toUpperCase());
    if (!c.img) { inicial(); return marco; }
    const img = el("img");
    img.src = c.img;
    img.alt = "";
    img.addEventListener("error", inicial);
    marco.append(img);
    return marco;
}

const fraccion = (c) => (c.pgMax ? c.pg / c.pgMax : 0);

// Color, texto y «caído» de una tarjeta según su vida
function pintarVida(li, c) {
    const f = fraccion(c);
    li.style.setProperty("--vida", `${Math.round(f * 100)}%`);
    li.dataset.salud = f > 0.5 ? "bien" : f > 0.25 ? "herido" : "grave";
    li.classList.toggle("co-caido", c.pg <= 0);
    li.querySelector(".co-barra").value = c.pg;
    li.querySelector(".co-pg").textContent = c.pg <= 0 ? "💀 Caído" : `❤ ${c.pg} / ${c.pgMax}`;
}

// Actualiza la tarjeta sin redibujar la lista, con un «-5» / «+3» flotante
function cambiarVida(li, c, valor) {
    const nueva = Math.min(c.pgMax, Math.max(0, valor));
    const cambio = nueva - c.pg;
    c.pg = nueva;
    pintarVida(li, c);
    pintarOrden();
    guardar();
    if (!cambio) return;
    const aviso = el("span", `co-flota ${cambio < 0 ? "co-flota--dano" : "co-flota--cura"}`, cambio > 0 ? `+${cambio}` : String(cambio));
    li.append(aviso);
    setTimeout(() => aviso.remove(), 900);
}

function fila(c) {
    const li = el("li", "co-fila");
    li.dataset.id = c.id;
    if (c.id === combate.turno) { li.classList.add("co-turno"); li.setAttribute("aria-current", "true"); }

    const cab = el("div", "co-cab");
    const quien = el("div", "co-quien");
    quien.append(
        el("strong", "", c.nombre),
        el("span", "co-meta", `${c.jugador ? "Jugador" : c.boss ? "Boss" : "Enemigo"}${c.ca ? ` · 🛡 ${c.ca}` : ""}`),
    );
    const iniciativa = el("label", "co-iniciativa");
    const ini = campo("co-ini", c.ini, `Iniciativa de ${c.nombre}`);
    ini.placeholder = "–";
    iniciativa.append(ini, el("span", "", "Inic."));
    cab.append(retrato(c), quien, iniciativa);

    // La barra de vida es un deslizador: se arrastra hasta el valor que se quiera
    const barra = el("input", "co-barra");
    barra.type = "range";
    barra.min = 0;
    barra.max = c.pgMax;
    barra.setAttribute("aria-label", `Puntos de golpe de ${c.nombre}`);
    barra.addEventListener("input", () => {
        li.style.setProperty("--vida", `${c.pgMax ? (barra.value / c.pgMax) * 100 : 0}%`);
        li.querySelector(".co-pg").textContent = `❤ ${barra.value} / ${c.pgMax}`;
    });

    const botones = el("div", "co-rapidos");
    for (const n of [-10, -5, -1, 1, 5, 10]) {
        const b = boton(n > 0 ? `+${n}` : `−${-n}`, "vida", `co-golpe ${n < 0 ? "co-golpe--dano" : "co-golpe--cura"}`);
        b.dataset.n = n;
        b.setAttribute("aria-label", `${n < 0 ? "Quitar" : "Curar"} ${Math.abs(n)} a ${c.nombre}`);
        botones.append(b);
    }

    const estados = el("div", "co-estados");
    c.estados.forEach((e) => {
        const chip = boton(`${ICONOS[e] ?? ""} ${e} ×`, "quitar-estado", "co-chip");
        chip.dataset.estado = e;
        estados.append(chip);
    });
    const selector = el("select", "co-estado-nuevo");
    selector.setAttribute("aria-label", `Añadir estado a ${c.nombre}`);
    selector.append(new Option("+ Estado", ""), ...ESTADOS.filter((e) => !c.estados.includes(e)).map((e) => new Option(`${ICONOS[e]} ${e}`, e)));
    const quitar = boton("×", "quitar", "co-quitar");
    quitar.setAttribute("aria-label", `Quitar a ${c.nombre} del combate`);
    estados.append(selector);

    li.append(quitar, cab, el("span", "co-pg"), barra, botones, estados);
    pintarVida(li, c);
    return li;
}

// Tira de retratos con el orden de turnos
function pintarOrden() {
    $("co-orden").replaceChildren(...combate.lista.map((c) => {
        const ficha = el("span", "co-ficha");
        if (c.id === combate.turno) ficha.classList.add("co-ficha--activa");
        if (c.pg <= 0) ficha.classList.add("co-ficha--caida");
        ficha.title = c.nombre;
        ficha.append(retrato(c), el("small", "", c.ini ?? "–"));
        return ficha;
    }));
}

function pintar() {
    $("co-lista").replaceChildren(...combate.lista.map(fila));
    pintarOrden();
    const actual = combate.lista.find((c) => c.id === combate.turno);
    $("co-estado").textContent = actual
        ? `Ronda ${combate.ronda} · Turno de ${actual.nombre}`
        : (combate.lista.length ? `${combate.lista.length} combatientes` : "Sin combatientes: añade alguno abajo");
    document.querySelector('[data-accion="turno"]').textContent = actual ? "Siguiente turno" : "Empezar";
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
    if (accion === "vida") return cambiarVida(li, c, c.pg + Number(b.dataset.n));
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
    if (e.target.matches(".co-barra")) {
        return cambiarVida(li, c, Number(e.target.value));
    } else if (e.target.matches(".co-ini")) {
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
