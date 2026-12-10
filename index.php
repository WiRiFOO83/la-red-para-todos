<?php
/* Portada. Todo es estático salvo el bloque «Último artículo», que sale de la base de datos. */
declare(strict_types=1);
require __DIR__ . '/includes/publico.php';

try {
    $ultimo = articulos_publicados([], 1)[0] ?? null;
} catch (Throwable $e) {
    // Si la base de datos falla, la portada se muestra igualmente, sin ese bloque
    error_log('[web] Portada sin último artículo: ' . $e->getMessage());
    $ultimo = null;
}
?><!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
  <meta charset="utf-8">
<!-- Google Tag Manager (GTM-WH2NC3CL). Consentimiento denegado salvo que se acepte en el banner de cookies -->
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  // Estado inicial del consentimiento: denegado salvo que la persona ya aceptara la analítica en el banner (cookie cc_cookie)
  var ccAnalitica = false;
  try { var cc = document.cookie.match(/(?:^|; )cc_cookie=([^;]*)/); ccAnalitica = !!cc && JSON.parse(decodeURIComponent(cc[1])).categories.indexOf('analytics') !== -1; } catch (e) {}
  gtag('consent', 'default', {ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: ccAnalitica ? 'granted' : 'denied', wait_for_update: 500});
  gtag('js', new Date());
</script>
<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-WH2NC3CL"></script>
<!-- Fin Google Tag Manager -->
<!-- Banner de cookies (CookieConsent v3, MIT) -->
<link rel="stylesheet" href="/assets/vendor/cookieconsent/cookieconsent.css?v=3.3.1">
<link rel="stylesheet" href="/assets/cookies.css?v=20261210-1">
<script defer src="/assets/vendor/cookieconsent/cookieconsent.umd.js?v=3.3.1"></script>
<script defer src="/assets/cookies.js?v=20261210-1"></script>

  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>La red para todos | Blog de accesibilidad web</title>
  <meta name="description" content="Blog divulgativo sobre accesibilidad web: normativa (Ley 11/2023, RD 1112/2018), guías prácticas, mitos, diseño accesible y herramientas, explicado con claridad.">
  <meta name="robots" content="index, follow">
  <meta name="theme-color" content="#FBF9F5">
  <meta property="og:title" content="La red para todos | Blog de accesibilidad web">
  <meta property="og:description" content="Blog divulgativo sobre accesibilidad web: normativa (Ley 11/2023, RD 1112/2018), guías prácticas, mitos, diseño accesible y herramientas, explicado con claridad.">
  <meta property="og:type" content="website">
  <meta property="og:image" content="https://pub-bb2e103a32db4e198524a2e9ed8f35b4.r2.dev/lovp_1enm8b9se69svr75h87wr0er6p/2044ec22bdce0bc6ef4a4c18564deb4a_1795806310897.png">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="La red para todos | Blog de accesibilidad web">
  <meta name="twitter:image" content="https://pub-bb2e103a32db4e198524a2e9ed8f35b4.r2.dev/lovp_1enm8b9se69svr75h87wr0er6p/2044ec22bdce0bc6ef4a4c18564deb4a_1795806310897.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&amp;family=DM+Sans:wght@400;500;600&amp;family=Outfit:wght@500;600;700&amp;display=swap">
  <link rel="stylesheet" href="/styles.css?v=20261208-2">
  <link rel="icon" type="image/png" href="/favicon.png">
</head>
<body>
<a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-heading focus:px-5 focus:py-3 focus:text-background">Saltar al contenido</a>

<header class="sticky top-0 z-40 border-b border-border bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/85">
  <div class="container-page flex h-20 items-center justify-between gap-4 md:h-24">
    <a class="flex shrink-0 items-center" href="/"><img src="/assets/logo.webp" alt="La red para todos — inicio" width="1254" height="1254" class="h-16 w-auto md:h-20"></a>
    <nav aria-label="Principal" class="hidden lg:block">
      <ul class="flex items-center gap-1"><li><a class="inline-flex min-h-11 items-center rounded-md px-3 text-[0.95rem] text-heading transition-colors hover:text-accent-foreground" href="/" aria-current="page">Inicio</a></li><li><a class="inline-flex min-h-11 items-center rounded-md px-3 text-[0.95rem] text-heading transition-colors hover:text-accent-foreground" href="/blog">Artículos</a></li><li><a class="inline-flex min-h-11 items-center rounded-md px-3 text-[0.95rem] text-heading transition-colors hover:text-accent-foreground" href="/test-puntos-ciegos">Test de accesibilidad</a></li><li><a class="inline-flex min-h-11 items-center rounded-md px-3 text-[0.95rem] text-heading transition-colors hover:text-accent-foreground" href="/sobre-mi">Sobre mí</a></li></ul>
    </nav>
    <div class="flex items-center gap-2">
      <button type="button" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full text-[0.95rem] font-medium cursor-pointer transition-colors [&amp;_svg]:pointer-events-none [&amp;_svg]:size-4 [&amp;_svg]:shrink-0 text-heading hover:bg-secondary h-11 w-11 lg:hidden" aria-expanded="false" aria-controls="menu-movil" aria-label="Abrir menú"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-menu" aria-hidden="true"><path d="M4 5h16"></path><path d="M4 12h16"></path><path d="M4 19h16"></path></svg></button>
    </div>
  </div>
  <!-- Menú móvil propio: script.js lo reutiliza si ya existe en la página -->
  <nav id="menu-movil" aria-label="Principal móvil" class="border-t border-border lg:hidden" hidden>
    <ul class="container-page flex flex-col py-3"><li><a class="inline-flex min-h-11 w-full items-center rounded-md px-3 text-[0.95rem] text-heading transition-colors hover:text-accent-foreground" href="/" aria-current="page">Inicio</a></li><li><a class="inline-flex min-h-11 w-full items-center rounded-md px-3 text-[0.95rem] text-heading transition-colors hover:text-accent-foreground" href="/blog">Artículos</a></li><li><a class="inline-flex min-h-11 w-full items-center rounded-md px-3 text-[0.95rem] text-heading transition-colors hover:text-accent-foreground" href="/test-puntos-ciegos">Test de accesibilidad</a></li><li><a class="inline-flex min-h-11 w-full items-center rounded-md px-3 text-[0.95rem] text-heading transition-colors hover:text-accent-foreground" href="/sobre-mi">Sobre mí</a></li></ul>
  </nav>
</header>

<main id="contenido" tabindex="-1" class="outline-none">

  <!-- Presentación -->
  <section aria-labelledby="hero-title" class="container-page pb-20 pt-14 md:pb-28 md:pt-20">
    <div class="grid items-center gap-12 lg:grid-cols-12">
      <div class="lg:col-span-7">
        <p class="eyebrow">Blog de accesibilidad digital</p>
        <h1 id="hero-title" class="mt-4 text-[2.6rem] font-semibold leading-[1.05] md:text-6xl lg:text-[4.25rem]">La accesibilidad web, <span class="highlight">explicada con claridad</span></h1>
        <p class="mt-8 max-w-xl text-lg">Normativa, guías prácticas y buenas prácticas para que cualquier persona pueda usar tu web. Sin tecnicismos innecesarios y con ejemplos reales.</p>
        <div class="mt-10 flex flex-wrap gap-3">
          <a class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full font-medium cursor-pointer transition-colors [&amp;_svg]:pointer-events-none [&amp;_svg]:size-4 [&amp;_svg]:shrink-0 bg-primary text-primary-foreground shadow-sm hover:bg-primary-hover min-h-12 px-6 text-base" href="/blog">Leer los artículos <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg></a>
          <a class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full font-medium cursor-pointer transition-colors [&amp;_svg]:pointer-events-none [&amp;_svg]:size-4 [&amp;_svg]:shrink-0 border border-border-strong bg-card text-heading hover:border-primary hover:text-accent-foreground min-h-12 px-6 text-base" href="/test-puntos-ciegos">Hacer el test de accesibilidad</a>
        </div>
      </div>
      <figure class="rounded-3xl border border-border bg-secondary p-3 shadow-soft lg:col-span-5">
        <img src="/assets/manos.webp" alt="" width="1408" height="768" fetchpriority="high" class="aspect-[16/10] w-full rounded-2xl object-cover object-[60%_center] lg:aspect-[4/5]">
      </figure>
    </div>
  </section>

  <!-- Último artículo -->
  <?php if ($ultimo): ?>
  <section aria-labelledby="ultimo-title" class="border-y border-border py-20 md:py-28">
    <div class="container-page">
      <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
          <p class="eyebrow">Último artículo</p>
          <h2 id="ultimo-title" class="mt-4 text-3xl md:text-[2.6rem]">Lo más reciente del blog</h2>
        </div>
        <a class="inline-flex min-h-11 items-center gap-2 font-medium text-primary hover:text-primary-hover" href="/blog">Ver todos los artículos <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg></a>
      </div>
      <div class="mt-12"><?= tarjeta_articulo($ultimo, 'h3', true) ?></div>
    </div>
  </section>
  <?php endif; ?>

  <!-- Categorías -->
  <section aria-labelledby="temas-title" class="py-20 md:py-28">
    <div class="container-page">
      <p class="eyebrow">Temas</p>
      <h2 id="temas-title" class="mt-4 max-w-3xl text-3xl md:text-[2.6rem]">Explora el blog por temas</h2>
      <p class="mt-6 max-w-3xl text-lg">Cada artículo pertenece a una de estas categorías, para que encuentres rápido lo que necesitas.</p>
      <ul class="home-grid-3 mt-14"><li class="flex flex-col rounded-3xl border border-border bg-card p-8 shadow-soft"><h3 class="text-xl md:text-2xl"><a class="hover:text-accent-foreground" href="/blog">Normativa</a></h3><p class="mt-3">Qué dicen la Ley 11/2023, el RD 1112/2018 y la Directiva Europea de Accesibilidad, a quién obligan y qué plazos hay.</p><p class="mt-auto pt-6 font-mono text-xs uppercase tracking-[0.14em] text-primary">1 artículo</p></li><li class="flex flex-col rounded-3xl border border-border bg-card p-8 shadow-soft"><h3 class="text-xl md:text-2xl">Guías prácticas</h3><p class="mt-3">Paso a paso para revisar y mejorar tu web: navegación por teclado, textos alternativos, formularios, contraste…</p><p class="mt-auto pt-6 font-mono text-xs uppercase tracking-[0.14em] text-foreground">Próximamente</p></li><li class="flex flex-col rounded-3xl border border-border bg-card p-8 shadow-soft"><h3 class="text-xl md:text-2xl">Mitos</h3><p class="mt-3">Lo que se suele creer sobre la accesibilidad (widgets, plugins, «mi web ya cumple») y lo que de verdad funciona.</p><p class="mt-auto pt-6 font-mono text-xs uppercase tracking-[0.14em] text-foreground">Próximamente</p></li><li class="flex flex-col rounded-3xl border border-border bg-card p-8 shadow-soft"><h3 class="text-xl md:text-2xl">Diseño accesible</h3><p class="mt-3">Color, tipografía, componentes y patrones de interfaz pensados para que todas las personas puedan usarlos.</p><p class="mt-auto pt-6 font-mono text-xs uppercase tracking-[0.14em] text-foreground">Próximamente</p></li><li class="flex flex-col rounded-3xl border border-border bg-card p-8 shadow-soft"><h3 class="text-xl md:text-2xl">Herramientas</h3><p class="mt-3">Lectores de pantalla, validadores y extensiones: para qué sirve cada una y qué no pueden detectar.</p><p class="mt-auto pt-6 font-mono text-xs uppercase tracking-[0.14em] text-foreground">Próximamente</p></li><li class="flex flex-col rounded-3xl border border-border bg-card p-8 shadow-soft"><h3 class="text-xl md:text-2xl">Actualidad</h3><p class="mt-3">Novedades normativas, criterios WCAG, sanciones y noticias del mundo de la accesibilidad digital.</p><p class="mt-auto pt-6 font-mono text-xs uppercase tracking-[0.14em] text-foreground">Próximamente</p></li></ul>
    </div>
  </section>

  <!-- Empieza por aquí -->
  <section aria-labelledby="empieza-title" class="border-y border-border py-20 md:py-28">
    <div class="container-page">
      <div class="grid gap-6 lg:grid-cols-12 lg:gap-12">
        <div class="lg:col-span-6">
          <p class="eyebrow">Empieza por aquí</p>
          <h2 id="empieza-title" class="mt-4 text-3xl md:text-[2.6rem]">Las tres dudas más habituales</h2>
        </div>
        <div class="text-lg lg:col-span-6 lg:pt-10">
          <p>Si es la primera vez que te acercas a la accesibilidad web, seguramente te estés haciendo alguna de estas preguntas.</p>
        </div>
      </div>
      <ul class="mt-14 grid overflow-hidden rounded-3xl border border-border bg-card md:grid-cols-3"><li class="flex flex-col border-border p-8 md:p-10 [&amp;:not(:last-child)]:border-b md:[&amp;:not(:last-child)]:border-b-0 md:[&amp;:not(:last-child)]:border-r"><span class="font-mono text-sm text-ocre" aria-hidden="true">01</span><h3 class="mt-5 text-xl md:text-2xl">¿Me afecta la ley de accesibilidad?</h3><p class="mt-4">Quién está obligado por la Ley 11/2023 y el RD 1112/2018, y por qué muchas pymes y tiendas online lo están sin saberlo.</p><a class="mt-6 inline-flex min-h-11 items-center gap-2 font-medium text-primary hover:text-primary-hover" href="/blog/esta-tu-web-perdiendo-clientes-e-incumpliendo-la-ley-de-accesibilidad-sin-que-nadie-te-lo-haya-dicho">Leer el artículo<span class="sr-only">: ¿Me afecta la ley de accesibilidad?</span> <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg></a></li><li class="flex flex-col border-border p-8 md:p-10 [&amp;:not(:last-child)]:border-b md:[&amp;:not(:last-child)]:border-b-0 md:[&amp;:not(:last-child)]:border-r"><span class="font-mono text-sm text-ocre" aria-hidden="true">02</span><h3 class="mt-5 text-xl md:text-2xl">¿Por dónde empiezo a revisar mi web?</h3><p class="mt-4">Diez preguntas sencillas para descubrir los puntos ciegos más habituales, sin conocimientos técnicos.</p><a class="mt-6 inline-flex min-h-11 items-center gap-2 font-medium text-primary hover:text-primary-hover" href="/test-puntos-ciegos">Hacer el test<span class="sr-only">: ¿Por dónde empiezo a revisar mi web?</span> <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg></a></li><li class="flex flex-col border-border p-8 md:p-10 [&amp;:not(:last-child)]:border-b md:[&amp;:not(:last-child)]:border-b-0 md:[&amp;:not(:last-child)]:border-r"><span class="font-mono text-sm text-ocre" aria-hidden="true">03</span><h3 class="mt-5 text-xl md:text-2xl">¿Basta con instalar un plugin?</h3><p class="mt-4">Por qué los widgets y barras de accesibilidad automáticas no resuelven las barreras reales del código.</p><p class="mt-6 font-mono text-xs uppercase tracking-[0.14em] text-foreground">Próximamente en Mitos</p></li></ul>
    </div>
  </section>

  <!-- Test -->
  <section aria-labelledby="test-title" class="py-20 md:py-28">
    <div class="container-page">
      <div class="relative grid gap-10 overflow-hidden rounded-3xl border border-border bg-muted p-8 md:p-12 lg:grid-cols-12 lg:items-center">
        <span aria-hidden="true" class="absolute inset-y-10 left-0 w-1 rounded-r-full bg-primary"></span>
        <div class="lg:col-span-8">
          <p class="eyebrow">Autoevaluación gratuita</p>
          <h2 id="test-title" class="mt-4 text-3xl md:text-[2.2rem]">El test de los 10 puntos ciegos digitales</h2>
          <p class="mt-4 text-lg">Diez preguntas sobre situaciones reales de tu web —teclado, imágenes, formularios, contraste, documentos…— y un resultado orientativo para saber por dónde empezar.</p>
        </div>
        <div class="lg:col-span-4">
          <a class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full font-medium cursor-pointer transition-colors [&amp;_svg]:pointer-events-none [&amp;_svg]:size-4 [&amp;_svg]:shrink-0 bg-primary text-primary-foreground shadow-sm hover:bg-primary-hover min-h-12 px-6 text-base" href="/test-puntos-ciegos">Hacer el test <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg></a>
        </div>
      </div>
    </div>
  </section>

  <!-- Sobre el blog -->
  <section aria-labelledby="sobre-title" class="border-y border-border py-20 md:py-28">
    <div class="container-page grid gap-10 lg:grid-cols-12">
      <div class="lg:col-span-5">
        <p class="eyebrow">Sobre el blog</p>
        <h2 id="sobre-title" class="mt-4 text-3xl md:text-[2.6rem]">Una red en la que quepamos todas las personas</h2>
      </div>
      <div class="lg:col-span-7">
        <p class="text-lg">La red para todos nace para acercar la accesibilidad web a quien hace, gestiona o encarga páginas web: pymes, comercios online, administraciones, diseñadores y equipos de contenido.</p>
        <p class="mt-6 border-l-2 border-primary pl-6 font-display text-2xl font-medium leading-snug text-heading md:text-[1.9rem]">Una web accesible no es un requisito más: es una web que funciona para todo el mundo.</p>
        <a class="mt-8 inline-flex min-h-11 items-center gap-2 font-medium text-primary hover:text-primary-hover" href="/sobre-mi">Conoce quién está detrás <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg></a>
      </div>
    </div>
  </section>

  <!-- Newsletter -->
  <section id="newsletter" aria-labelledby="newsletter-title" class="pt-20 md:pt-28">
    <div class="container-page">
      <div class="relative grid gap-10 overflow-hidden rounded-3xl border border-border bg-card p-8 shadow-soft md:p-12 lg:grid-cols-12 lg:items-center">
        <span aria-hidden="true" class="absolute inset-y-10 left-0 w-1 rounded-r-full bg-primary"></span>
        <div class="lg:col-span-6">
          <p class="eyebrow">Newsletter</p>
          <h2 id="newsletter-title" class="mt-4 text-3xl md:text-[2.2rem]">Recibe los nuevos artículos en tu email</h2>
          <p class="mt-4 text-lg">Novedades sobre la Ley 11/2023, guías prácticas y los nuevos artículos del blog. Sin spam y con baja en un clic.</p>
        </div>
        <div class="lg:col-span-6">
          <!-- Pendiente: conectar con un servicio de newsletter. Mientras tanto, el formulario valida los datos pero NO los envía ni los guarda. -->
          <form id="newsletter-form" aria-label="Suscripción a la newsletter">
            <p class="mb-4 text-sm">Los campos marcados con <span class="text-primary">*</span> son obligatorios.</p>
            <label for="newsletter-email" class="mb-2 block text-sm font-medium text-heading">Tu email<span class="text-primary" aria-hidden="true"> *</span></label>
            <div class="flex flex-col gap-3 sm:flex-row">
              <input id="newsletter-email" type="email" autocomplete="email" required aria-required="true" class="min-h-12 w-full flex-1 rounded-full border border-input bg-background px-5 text-base text-heading transition-colors hover:border-foreground/60 aria-[invalid=true]:border-destructive" name="email">
              <button class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full font-medium cursor-pointer transition-colors [&amp;_svg]:pointer-events-none [&amp;_svg]:size-4 [&amp;_svg]:shrink-0 bg-primary text-primary-foreground shadow-sm hover:bg-primary-hover min-h-12 px-6 text-base shrink-0" type="submit">Suscribirme <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg></button>
            </div>
            <p id="newsletter-email-error" class="newsletter-error mt-2 text-sm font-medium text-destructive" hidden></p>
            <div class="mt-5 flex items-start gap-3">
              <input id="newsletter-consent" type="checkbox" required aria-required="true" class="mt-0.5 h-5 w-5 shrink-0 cursor-pointer accent-primary" name="consent">
              <label for="newsletter-consent" class="cursor-pointer text-sm">He leído y acepto la <a class="link-inline" href="/politica-de-privacidad">política de privacidad</a><span class="text-primary" aria-hidden="true"> *</span></label>
            </div>
            <p id="newsletter-consent-error" class="newsletter-error mt-2 text-sm font-medium text-destructive" hidden></p>
            <p id="newsletter-status" role="status" class="mt-5 text-sm font-medium text-heading"></p>
          </form>
        </div>
      </div>
    </div>
  </section>

</main>

<footer class="mt-24 border-t border-border bg-secondary">
  <div class="container-page grid gap-10 py-16 sm:grid-cols-12 sm:gap-6 lg:gap-12">
    <div class="sm:col-span-12 lg:col-span-6">
      <img src="/assets/logo.webp" alt="La red para todos" width="1254" height="1254" class="h-24 w-auto">
      <p class="mt-6 max-w-sm text-sm">Blog divulgativo sobre accesibilidad web. Esta web se ha diseñado siguiendo las pautas WCAG 2.2 AA. Si encuentras alguna barrera, consulta nuestra <a class="link-inline" href="/declaracion-de-accesibilidad">declaración de accesibilidad</a>.</p>
    </div>
    <nav aria-labelledby="pie-blog" class="home-foot-col">
      <h2 id="pie-blog" class="eyebrow">Blog</h2>
      <ul class="mt-4 space-y-1"><li><a class="inline-flex min-h-11 items-center text-[0.95rem] text-heading transition-colors hover:text-accent-foreground md:min-h-9" href="/" aria-current="page">Inicio</a></li><li><a class="inline-flex min-h-11 items-center text-[0.95rem] text-heading transition-colors hover:text-accent-foreground md:min-h-9" href="/blog">Artículos</a></li><li><a class="inline-flex min-h-11 items-center text-[0.95rem] text-heading transition-colors hover:text-accent-foreground md:min-h-9" href="/test-puntos-ciegos">Test de accesibilidad</a></li><li><a class="inline-flex min-h-11 items-center text-[0.95rem] text-heading transition-colors hover:text-accent-foreground md:min-h-9" href="/sobre-mi">Sobre mí</a></li></ul>
    </nav>
    <nav aria-labelledby="pie-legal" class="home-foot-col">
      <h2 id="pie-legal" class="eyebrow">Legal</h2>
      <ul class="mt-4 space-y-1">
        <li><a class="inline-flex min-h-11 items-center text-[0.95rem] text-heading transition-colors hover:text-accent-foreground md:min-h-9" href="/aviso-legal">Aviso legal</a></li>
        <li><a class="inline-flex min-h-11 items-center text-[0.95rem] text-heading transition-colors hover:text-accent-foreground md:min-h-9" href="/politica-de-privacidad">Política de privacidad</a></li>
        <li><a class="inline-flex min-h-11 items-center text-[0.95rem] text-heading transition-colors hover:text-accent-foreground md:min-h-9" href="/politica-de-cookies">Política de cookies</a></li>
        <li><button type="button" class="cc-pie-btn inline-flex min-h-11 items-center text-[0.95rem] text-heading transition-colors hover:text-accent-foreground md:min-h-9" data-cc="show-preferencesModal" aria-haspopup="dialog">Configurar cookies</button></li>
        <li><a class="inline-flex min-h-11 items-center text-[0.95rem] text-heading transition-colors hover:text-accent-foreground md:min-h-9" href="/declaracion-de-accesibilidad">Declaración de accesibilidad</a></li>
      </ul>
    </nav>
  </div>
  <div class="border-t border-border-strong/60">
    <p class="container-page py-6 text-sm">© 2026 La red para todos. Todos los derechos reservados.</p>
  </div>
</footer>

<script src="/script.js?v=20261208-2"></script>
<script>
  /* Validación accesible de la newsletter (WCAG 3.3.1, 3.3.3 y 4.1.3).
     Aún no hay servicio de newsletter conectado: el formulario NO envía ni guarda ningún dato. */
  (function () {
    var form = document.getElementById("newsletter-form");
    if (!form) return;
    form.noValidate = true; // con JavaScript, usamos mensajes propios en lugar de los del navegador
    var email = document.getElementById("newsletter-email");
    var consent = document.getElementById("newsletter-consent");
    var status = document.getElementById("newsletter-status");
    var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

    function setError(field, errorId, message) {
      var error = document.getElementById(errorId);
      if (message) {
        error.textContent = message;
        error.hidden = false;
        field.setAttribute("aria-invalid", "true");
        field.setAttribute("aria-describedby", errorId);
      } else {
        error.textContent = "";
        error.hidden = true;
        field.removeAttribute("aria-invalid");
        field.removeAttribute("aria-describedby");
      }
    }

    function checkEmail() {
      var value = email.value.trim();
      if (!value) return "Escribe tu email para suscribirte.";
      if (!EMAIL_RE.test(value)) return "El email no parece válido. Revisa que tenga el formato nombre@dominio.es.";
      return "";
    }

    function checkConsent() {
      return consent.checked ? "" : "Para suscribirte tienes que aceptar la política de privacidad.";
    }

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      status.textContent = "";
      var emailError = checkEmail();
      var consentError = checkConsent();
      setError(email, "newsletter-email-error", emailError);
      setError(consent, "newsletter-consent-error", consentError);

      if (emailError || consentError) {
        // Lleva el foco al primer campo con error; el lector de pantalla lee el mensaje asociado
        (emailError ? email : consent).focus();
        return;
      }
      status.textContent = "¡Gracias! La newsletter estará disponible muy pronto. Por ahora no hemos guardado tu email.";
    });

    // Al corregir un campo, el mensaje de error desaparece
    email.addEventListener("input", function () {
      if (email.getAttribute("aria-invalid") === "true" && !checkEmail()) setError(email, "newsletter-email-error", "");
    });
    consent.addEventListener("change", function () {
      if (consent.checked) setError(consent, "newsletter-consent-error", "");
    });
  })();
</script>
</body>
</html>
