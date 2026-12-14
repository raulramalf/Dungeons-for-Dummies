/* Perfil: al elegir una paleta se previsualiza al instante; se guarda al enviar el formulario. */
document.querySelectorAll("[data-temas] input[name='tema']").forEach((radio) => {
    radio.addEventListener("change", () => {
        document.documentElement.dataset.theme = radio.value;
    });
});
