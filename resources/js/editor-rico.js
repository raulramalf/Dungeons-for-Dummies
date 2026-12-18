/* Editor de texto «tipo Word» para las descripciones del homebrew: negrita, títulos, listas,
 * citas y tablas, y se puede pegar desde Word o una web. El resultado se guarda como HTML en
 * el textarea original (el servidor lo vuelve a limpiar). Sin JS queda el textarea normal. */
import { Editor } from "@tiptap/core";
import StarterKit from "@tiptap/starter-kit";
import { TableKit } from "@tiptap/extension-table";

const BOTONES = [
    ["negrita", "B", "Negrita", (e) => e.chain().focus().toggleBold().run(), (e) => e.isActive("bold")],
    ["cursiva", "I", "Cursiva", (e) => e.chain().focus().toggleItalic().run(), (e) => e.isActive("italic")],
    ["subrayado", "U", "Subrayado", (e) => e.chain().focus().toggleUnderline().run(), (e) => e.isActive("underline")],
    ["h2", "T1", "Título", (e) => e.chain().focus().toggleHeading({ level: 2 }).run(), (e) => e.isActive("heading", { level: 2 })],
    ["h3", "T2", "Subtítulo", (e) => e.chain().focus().toggleHeading({ level: 3 }).run(), (e) => e.isActive("heading", { level: 3 })],
    ["lista", "• Lista", "Lista con viñetas", (e) => e.chain().focus().toggleBulletList().run(), (e) => e.isActive("bulletList")],
    ["numerada", "1. Lista", "Lista numerada", (e) => e.chain().focus().toggleOrderedList().run(), (e) => e.isActive("orderedList")],
    ["cita", "Cita", "Cita", (e) => e.chain().focus().toggleBlockquote().run(), (e) => e.isActive("blockquote")],
    ["tabla", "Tabla", "Insertar tabla", (e) => e.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run(), () => false],
    ["fila", "+ Fila", "Añadir fila a la tabla", (e) => e.chain().focus().addRowAfter().run(), () => false, "tabla"],
    ["columna", "+ Col.", "Añadir columna a la tabla", (e) => e.chain().focus().addColumnAfter().run(), () => false, "tabla"],
    ["quitar-fila", "− Fila", "Quitar fila de la tabla", (e) => e.chain().focus().deleteRow().run(), () => false, "tabla"],
    ["quitar-columna", "− Col.", "Quitar columna de la tabla", (e) => e.chain().focus().deleteColumn().run(), () => false, "tabla"],
    ["quitar-tabla", "Borrar tabla", "Borrar la tabla", (e) => e.chain().focus().deleteTable().run(), () => false, "tabla"],
];

const escapar = (t) => t.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");

/** Un texto sin etiquetas (lo antiguo) pasa a párrafos; el HTML se deja como está. */
export function aHtml(valor) {
    if (!valor.trim()) return "";
    if (/<\s*\/?\s*[a-zA-Z]/.test(valor)) return valor;
    return valor.split(/\n{2,}/).map((p) => `<p>${escapar(p.trim()).replace(/\n/g, "<br>")}</p>`).join("");
}

export function iniciarEditor(textarea) {
    if (textarea.dataset.ricoListo) return;
    textarea.dataset.ricoListo = "1";

    const caja = document.createElement("div");
    caja.className = "rico";
    const barra = document.createElement("div");
    barra.className = "rico-barra";
    barra.setAttribute("role", "toolbar");
    barra.setAttribute("aria-label", "Formato del texto");
    const cuerpo = document.createElement("div");
    cuerpo.className = "rico-cuerpo";
    caja.append(barra, cuerpo);
    textarea.after(caja);
    textarea.hidden = true;

    const etiqueta = textarea.getAttribute("aria-label") || document.querySelector(`label[for="${textarea.id}"]`)?.textContent?.replace("*", "").trim() || "Texto";

    const editor = new Editor({
        element: cuerpo,
        extensions: [StarterKit.configure({ heading: { levels: [2, 3, 4] }, link: false, code: false, codeBlock: false, strike: false }), TableKit.configure({ table: { resizable: false } })],
        content: aHtml(textarea.value),
        editorProps: { attributes: { class: "rico-contenido", "aria-label": etiqueta, role: "textbox", "aria-multiline": "true" } },
        onUpdate: ({ editor: e }) => { textarea.value = e.isEmpty ? "" : e.getHTML(); },
    });

    const botones = BOTONES.map(([id, texto, ayuda, accion, activo, solo]) => {
        const b = document.createElement("button");
        b.type = "button";
        b.className = "rico-btn";
        b.textContent = texto;
        b.title = ayuda;
        b.setAttribute("aria-label", ayuda);
        b.addEventListener("mousedown", (ev) => ev.preventDefault()); // no quita el foco del texto
        b.addEventListener("click", () => accion(editor));
        barra.append(b);
        return { b, activo, solo };
    });

    const refrescar = () => {
        const enTabla = editor.isActive("table");
        botones.forEach(({ b, activo, solo }) => {
            b.hidden = solo === "tabla" && !enTabla;
            b.setAttribute("aria-pressed", String(activo(editor)));
        });
    };
    editor.on("transaction", refrescar);
    refrescar();
}

export function iniciarEditores(raiz = document) {
    raiz.querySelectorAll("textarea[data-rico]").forEach(iniciarEditor);
}
