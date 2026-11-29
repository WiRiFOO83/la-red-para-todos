const menuButton = document.querySelector('button[aria-controls="menu-movil"]');
const headerInner = document.querySelector("header > div");

const NAV_LINK = "inline-flex min-h-11 w-full items-center rounded-md px-3 text-[0.95rem] text-heading transition-colors hover:text-accent-foreground";

if (menuButton && headerInner) {
  menuButton.addEventListener("click", () => {
    let mobileNav = document.getElementById("menu-movil");
    if (!mobileNav) {
      mobileNav = document.createElement("nav");
      mobileNav.id = "menu-movil";
      mobileNav.setAttribute("aria-label", "Principal móvil");
      mobileNav.className = "border-t border-border lg:hidden";
      mobileNav.innerHTML = `
        <ul class="container-page flex flex-col py-3">
          <li><a class="${NAV_LINK}" href="/#paquetes">Paquetes</a></li>
          <li><a class="${NAV_LINK}" href="/#proceso">Proceso</a></li>
          <li><a class="${NAV_LINK}" href="/#metodo">Método</a></li>
          <li><a class="${NAV_LINK}" href="/#preguntas">Preguntas</a></li>
          <li><a class="${NAV_LINK}" href="/blog">Blog</a></li>
          <li><a class="${NAV_LINK}" href="/test-puntos-ciegos">Test inicial</a></li>
          <li class="pt-3 pb-1 sm:hidden">
            <a class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-primary px-5 py-2.5 text-[0.95rem] font-medium text-primary-foreground shadow-sm hover:bg-primary-hover transition-colors min-h-11" href="/#contacto">Solicitar auditoría</a>
          </li>
        </ul>`;
      headerInner.parentElement.appendChild(mobileNav);
    }
    const isOpen = mobileNav.hidden === false;
    mobileNav.hidden = isOpen;
    menuButton.setAttribute("aria-expanded", String(!isOpen));
    // Update hamburger / X icon
    const svgPaths = menuButton.querySelectorAll("path");
    if (!isOpen) {
      // Show X icon
      menuButton.setAttribute("aria-label", "Cerrar menú");
      if (svgPaths.length >= 3) {
        svgPaths[0].setAttribute("d", "M18 6 6 18");
        svgPaths[1].setAttribute("d", "");
        svgPaths[2].setAttribute("d", "m6 6 12 12");
      }
    } else {
      // Show hamburger icon
      menuButton.setAttribute("aria-label", "Abrir menú");
      if (svgPaths.length >= 3) {
        svgPaths[0].setAttribute("d", "M4 5h16");
        svgPaths[1].setAttribute("d", "M4 12h16");
        svgPaths[2].setAttribute("d", "M4 19h16");
      }
    }
  });

  // Close menu when any link inside is clicked
  document.addEventListener("click", (e) => {
    const mobileNav = document.getElementById("menu-movil");
    if (!mobileNav || mobileNav.hidden) return;
    if (mobileNav.contains(e.target)) {
      mobileNav.hidden = true;
      menuButton.setAttribute("aria-expanded", "false");
      menuButton.setAttribute("aria-label", "Abrir menú");
      const svgPaths = menuButton.querySelectorAll("path");
      if (svgPaths.length >= 3) {
        svgPaths[0].setAttribute("d", "M4 5h16");
        svgPaths[1].setAttribute("d", "M4 12h16");
        svgPaths[2].setAttribute("d", "M4 19h16");
      }
    }
  });

  // Start closed
  const initialNav = document.getElementById("menu-movil");
  if (initialNav) initialNav.hidden = true;
}

const answers = [
  "No todas las empresas tienen las mismas obligaciones. Depende de su actividad, de los productos o servicios que ofrecen y de la normativa aplicable.",
  "Las consecuencias dependen de la normativa aplicable y de las circunstancias del incumplimiento.",
  "Es una evaluación que combina herramientas automáticas y comprobaciones manuales para detectar barreras y proponer mejoras.",
  "Sí. Las herramientas gratuitas permiten detectar algunos problemas, pero no identifican todas las barreras.",
  "El informe recoge los problemas detectados y las recomendaciones para abordarlos.",
  "El precio depende de las características de la web y del alcance de la evaluación.",
  "No necesariamente. La auditoría identifica barreras y propone mejoras; la corrección requiere un trabajo adicional.",
  "Sí. El alcance del análisis se puede adaptar a las características del proyecto.",
  "Conviene priorizar los problemas según su impacto en las personas usuarias, su gravedad y los requisitos aplicables.",
  "Mediante una revisión posterior de las correcciones realizadas.",
  "Sí. La formación ayuda a los equipos a incorporar criterios de accesibilidad a su trabajo diario.",
];

document.querySelectorAll('button[aria-expanded][data-orientation="vertical"]').forEach((button, index) => {
  button.addEventListener("click", () => {
    const expanded = button.getAttribute("aria-expanded") === "true";
    button.setAttribute("aria-expanded", String(!expanded));
    button.parentElement.parentElement.dataset.state = expanded ? "closed" : "open";
    const content = button.closest("div[data-orientation='vertical']")
      ?.querySelector('[role="region"][aria-labelledby="' + button.id + '"]');
    if (content) {
      content.hidden = expanded;
      if (!content.textContent.trim()) {
        content.innerHTML = `<p class="py-5 pr-12">${answers[index] || ""}</p>`;
      }
    }
  });
});
