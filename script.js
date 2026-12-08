/* Menú móvil: se abre con un solo toque, se cierra con Escape o al elegir un enlace */
(function () {
  var button = document.querySelector('button[aria-controls="menu-movil"]');
  var header = document.querySelector("header > div");
  if (!button || !header) return;

  var LINK = "inline-flex min-h-11 w-full items-center rounded-md px-3 text-[0.95rem] text-heading transition-colors hover:text-accent-foreground";
  var nav = document.getElementById("menu-movil");
  if (!nav) {
    // Respaldo por si alguna página no incluye el menú móvil en su HTML
    nav = document.createElement("nav");
    nav.id = "menu-movil";
    nav.setAttribute("aria-label", "Principal móvil");
    nav.className = "border-t border-border lg:hidden";
    nav.innerHTML =
      '<ul class="container-page flex flex-col py-3">' +
      '<li><a class="' + LINK + '" href="/">Inicio</a></li>' +
      '<li><a class="' + LINK + '" href="/blog">Artículos</a></li>' +
      '<li><a class="' + LINK + '" href="/test-puntos-ciegos">Test de accesibilidad</a></li>' +
      '<li><a class="' + LINK + '" href="/sobre-mi">Sobre mí</a></li>' +
      "</ul>";
    header.parentElement.appendChild(nav);
  }
  nav.hidden = true;

  var ICON_MENU = ["M4 5h16", "M4 12h16", "M4 19h16"];
  var ICON_CLOSE = ["M18 6 6 18", "", "m6 6 12 12"];

  function setOpen(open) {
    nav.hidden = !open;
    button.setAttribute("aria-expanded", String(open));
    button.setAttribute("aria-label", open ? "Cerrar menú" : "Abrir menú");
    var paths = button.querySelectorAll("path");
    var icon = open ? ICON_CLOSE : ICON_MENU;
    if (paths.length >= 3) paths.forEach(function (p, i) { if (i < 3) p.setAttribute("d", icon[i]); });
  }

  button.addEventListener("click", function () { setOpen(nav.hidden); });
  nav.addEventListener("click", function (e) { if (e.target.closest("a")) setOpen(false); });
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && !nav.hidden) { setOpen(false); button.focus(); }
  });
})();
