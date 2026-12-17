/* Paleta automática: si la persona no ha elegido ninguna y su sistema está en modo claro, se usa «Pergamino».
   Va como script clásico en el <head> para aplicarse antes de pintar y evitar el parpadeo. */
(function () {
    var h = document.documentElement;
    if (!h.hasAttribute('data-tema-auto') || !window.matchMedia) return;
    if (window.matchMedia('(prefers-color-scheme: light)').matches) {
        h.setAttribute('data-theme', 'pergamino');
        var m = document.querySelector('meta[name="theme-color"]');
        if (m) m.setAttribute('content', '#e2d3b0');
    }
})();
