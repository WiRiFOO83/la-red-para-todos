<?php
/*
 * Página de agradecimiento tras suscribirse a la newsletter: /gracias-suscripcion
 * Mientras la newsletter no esté activa, avisa de que todavía no se ha guardado ningún email.
 * No se indexa (no aporta nada en buscadores).
 */
declare(strict_types=1);

require __DIR__ . '/../includes/publico.php';

const BOTON = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full font-medium cursor-pointer transition-colors [&amp;_svg]:pointer-events-none [&amp;_svg]:size-4 [&amp;_svg]:shrink-0 min-h-12 px-6 text-base';

publico_cabecera([
    'titulo'      => 'Gracias por suscribirte',
    'descripcion' => 'Gracias por tu interés en la newsletter de La red para todos.',
    'extra'       => '<meta name="robots" content="noindex, follow"/>',
]);
?>
<div class="container-page py-16 md:py-24">
  <div class="mx-auto max-w-3xl text-center">
    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full border border-primary/40 bg-primary/10 text-heading">
      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
    </div>
    <p class="eyebrow mt-8">Suscripción</p>
    <h1 class="mt-4 text-4xl md:text-6xl">¡Gracias por suscribirte!</h1>
    <p class="mx-auto mt-6 max-w-2xl text-lg">Por ahora no tenemos activa la newsletter, pero la tendremos muy pronto. Todavía no hemos guardado tu email: cuando esté lista, podrás suscribirte para recibir novedades sobre accesibilidad web, usabilidad y normativa digital.</p>
    <div class="mt-10 flex flex-wrap items-center justify-center gap-4">
      <a class="<?= BOTON ?> bg-primary text-primary-foreground shadow-sm hover:bg-primary-hover" href="/blog">Leer el blog <?= ICONO_FLECHA ?></a>
      <a class="<?= BOTON ?> border border-border-strong bg-card text-heading hover:border-primary hover:text-accent-foreground" href="/">Volver al inicio</a>
    </div>
  </div>
</div>
<?php
publico_pie();
