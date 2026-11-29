const menuButton = document.querySelector('button[aria-controls="menu-movil"]');
const headerInner = document.querySelector("header > div");

if (menuButton && headerInner) {
  menuButton.addEventListener("click", () => {
    let mobileNav = document.getElementById("menu-movil");
    if (!mobileNav) {
      mobileNav = document.createElement("nav");
      mobileNav.id = "menu-movil";
      mobileNav.setAttribute("aria-label", "Principal móvil");
      mobileNav.className = "border-t border-border bg-background lg:hidden";
      mobileNav.innerHTML = `
        <ul class="container-page flex flex-col py-3">
          <li><a class="nav-link w-full" href="/#paquetes">Paquetes</a></li>
          <li><a class="nav-link w-full" href="/#proceso">Proceso</a></li>
          <li><a class="nav-link w-full" href="/#metodo">Método</a></li>
          <li><a class="nav-link w-full" href="/#preguntas">Preguntas</a></li>
          <li><a class="nav-link w-full" href="/#contacto">Solicitar auditoría</a></li>
        </ul>`;
      headerInner.parentElement.appendChild(mobileNav);
    }
    const open = mobileNav.hidden;
    mobileNav.hidden = !open;
    menuButton.setAttribute("aria-expanded", String(open));
  });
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
