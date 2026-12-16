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
