/* ============================================================================
   Reduce las imágenes en el navegador antes de subirlas. El servidor admite
   2 MB por archivo (y Vercel unos 4 MB por envío): una foto de móvil no cabe.
   Se escucha en captura para terminar antes de que actúen la vista previa o el
   auto-envío; al acabar se vuelve a lanzar el "change" con el archivo ya reducido.
   ============================================================================ */
const LADO_MAXIMO = 1600;
const PESO_SIN_TOCAR = 500 * 1024;
const listos = new WeakSet();

const reducible = (f) => /^image\/(jpeg|png|webp)$/.test(f.type) && f.size > PESO_SIN_TOCAR;

async function reducir(archivo) {
    if (!reducible(archivo)) return archivo;
    try {
        const imagen = await createImageBitmap(archivo);
        const escala = Math.min(1, LADO_MAXIMO / Math.max(imagen.width, imagen.height));
        const lienzo = document.createElement("canvas");
        lienzo.width = Math.round(imagen.width * escala);
        lienzo.height = Math.round(imagen.height * escala);
        lienzo.getContext("2d").drawImage(imagen, 0, 0, lienzo.width, lienzo.height);
        const blob = await new Promise((ok) => lienzo.toBlob(ok, "image/webp", 0.85));
        // Navegadores sin codificador WebP devuelven PNG: en ese caso se conserva el original
        if (!blob || blob.type !== "image/webp" || blob.size >= archivo.size) return archivo;
        return new File([blob], archivo.name.replace(/\.\w+$/, "") + ".webp", { type: blob.type });
    } catch {
        return archivo; // si no se puede leer, decide el servidor
    }
}

window.addEventListener(
    "change",
    async (e) => {
        const campo = e.target;
        if (campo.type !== "file" || listos.delete(campo) || ![...campo.files].some(reducible)) return;
        e.stopImmediatePropagation();

        const lote = new DataTransfer();
        for (const archivo of campo.files) lote.items.add(await reducir(archivo));
        campo.files = lote.files;

        listos.add(campo);
        campo.dispatchEvent(new Event("change", { bubbles: true }));
    },
    true,
);
