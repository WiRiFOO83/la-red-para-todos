<?php
/*
 * Plantilla y consultas de la web pública (portada, /blog y /blog/{slug}).
 * Reproduce la cabecera y el pie de las páginas estáticas.
 * nginx no sirve esta carpeta directamente.
 */
declare(strict_types=1);

require_once __DIR__ . '/../admin/includes/core.php';
require_once __DIR__ . '/../admin/includes/articulos.php';
require_once __DIR__ . '/../admin/includes/render.php';

const ASSETS_V = '20261208-2';
const BLOG_CSS_V = '20261210-1';
const SITIO = 'La red para todos';
const OG_IMAGEN_DEFECTO = 'https://pub-bb2e103a32db4e198524a2e9ed8f35b4.r2.dev/lovp_1enm8b9se69svr75h87wr0er6p/2044ec22bdce0bc6ef4a4c18564deb4a_1795806310897.png';
/** Google Tag Manager + banner de cookies. La misma etiqueta está copiada en las páginas estáticas y en index.php. */
const ETIQUETA_GTM = <<<'HTML'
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
HTML;

const ICONO_FLECHA = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>';

const NAV_LINK = 'inline-flex min-h-11 items-center rounded-md px-3 text-[0.95rem] text-heading transition-colors hover:text-accent-foreground';
const NAV_LINK_MOVIL = 'inline-flex min-h-11 w-full items-center rounded-md px-3 text-[0.95rem] text-heading transition-colors hover:text-accent-foreground';
const PIE_LINK = 'inline-flex min-h-11 items-center text-[0.95rem] text-heading transition-colors hover:text-accent-foreground md:min-h-9';

// ── URLs ──────────────────────────────────────────────────────────────────
function url_absoluta(string $url): string
{
    return preg_match('#^https?://#i', $url) ? $url : SITE_URL . '/' . ltrim($url, '/');
}

function url_articulo(string $slug): string
{
    return '/blog/' . rawurlencode($slug);
}

// ── Consultas ─────────────────────────────────────────────────────────────
/** Condición común: publicado y con fecha ya alcanzada (una fecha futura programa el artículo). */
function where_publicados(array $filtros, array &$params): string
{
    $sql = "a.estado = 'publicado' AND a.fecha <= ?";
    $params[] = date('Y-m-d H:i:s');
    if (!empty($filtros['categoria'])) {
        $sql .= ' AND c.slug = ?';
        $params[] = $filtros['categoria'];
    }
    if (($filtros['q'] ?? '') !== '') {
        $like = '%' . addcslashes($filtros['q'], '%_\\') . '%';
        $sql .= ' AND (a.titulo LIKE ? OR a.extracto LIKE ?)';
        $params[] = $like;
        $params[] = $like;
    }
    return $sql;
}

function articulos_publicados(array $filtros = [], int $limite = 10, int $offset = 0): array
{
    $params = [];
    $where = where_publicados($filtros, $params);
    return q_all(
        'SELECT a.id, a.titulo, a.slug, a.extracto, a.imagen, a.imagen_alt, a.destacado, a.fecha,
                c.nombre AS categoria, c.slug AS categoria_slug
           FROM articulos a LEFT JOIN categorias c ON c.id = a.categoria_id
          WHERE ' . $where . '
          ORDER BY a.fecha DESC, a.id DESC
          LIMIT ' . max(1, $limite) . ' OFFSET ' . max(0, $offset),
        $params
    );
}

function contar_publicados(array $filtros = []): int
{
    $params = [];
    $where = where_publicados($filtros, $params);
    $fila = q_one('SELECT COUNT(*) AS n FROM articulos a LEFT JOIN categorias c ON c.id = a.categoria_id WHERE ' . $where, $params);
    return (int) ($fila['n'] ?? 0);
}

/** Categorías que tienen al menos un artículo publicado. */
function categorias_con_articulos(): array
{
    return q_all(
        "SELECT c.nombre, c.slug FROM categorias c
          WHERE EXISTS (SELECT 1 FROM articulos a WHERE a.categoria_id = c.id AND a.estado = 'publicado' AND a.fecha <= ?)
          ORDER BY c.nombre",
        [date('Y-m-d H:i:s')]
    );
}

function articulo_publicado(string $slug): ?array
{
    return q_one(
        "SELECT a.*, c.nombre AS categoria, c.slug AS categoria_slug
           FROM articulos a LEFT JOIN categorias c ON c.id = a.categoria_id
          WHERE a.slug = ? AND a.estado = 'publicado' AND a.fecha <= ?",
        [$slug, date('Y-m-d H:i:s')]
    );
}

// ── Piezas de la página ───────────────────────────────────────────────────
/**
 * <head>, cabecera y apertura de <main>.
 * $meta: titulo, descripcion, imagen, tipo (website|article), canonical, extra (HTML para <head>)
 * $actual: inicio | blog | '' (para marcar aria-current en la navegación)
 */
function publico_cabecera(array $meta, string $actual = ''): void
{
    $titulo = ($meta['titulo'] ?? '') !== '' ? $meta['titulo'] . ' | ' . SITIO : SITIO;
    $desc = $meta['descripcion'] ?? '';
    $img = url_absoluta(($meta['imagen'] ?? '') !== '' ? $meta['imagen'] : OG_IMAGEN_DEFECTO);
    $canonical = isset($meta['canonical']) ? url_absoluta($meta['canonical']) : '';
    $nav = [['/', 'Inicio', 'inicio'], ['/blog', 'Artículos', 'blog'], ['/test-puntos-ciegos', 'Test de accesibilidad', 'test'], ['/sobre-mi', 'Sobre mí', 'sobre-mi']];
    $navHtml = static function (string $clase) use ($nav, $actual): string {
        $h = '';
        foreach ($nav as [$href, $texto, $clave]) {
            $h .= '<li><a class="' . $clase . '" href="' . $href . '"' . ($clave === $actual ? ' aria-current="page"' : '') . '>' . $texto . '</a></li>';
        }
        return $h;
    };
    ?><!DOCTYPE html><html lang="es" data-theme="light"><head><meta charset="utf-8"/>
<?= ETIQUETA_GTM ?>
<meta name="viewport" content="width=device-width, initial-scale=1"/>
<link rel="preconnect" href="https://fonts.googleapis.com"/><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous"/>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&amp;family=DM+Sans:wght@400;500;600&amp;family=Outfit:wght@500;600;700&amp;display=swap"/>
<link rel="stylesheet" href="/styles.css?v=<?= ASSETS_V ?>"/>
<title><?= e($titulo) ?></title>
<meta name="theme-color" content="#FBF9F5"/>
<?php if ($desc !== ''): ?><meta name="description" content="<?= e($desc) ?>"/>
<?php endif; ?>
<?php if ($canonical !== ''): ?><link rel="canonical" href="<?= e($canonical) ?>"/><meta property="og:url" content="<?= e($canonical) ?>"/>
<?php endif; ?>
<meta property="og:site_name" content="<?= SITIO ?>"/><meta property="og:locale" content="es_ES"/>
<meta property="og:title" content="<?= e($titulo) ?>"/><meta property="og:description" content="<?= e($desc) ?>"/>
<meta property="og:type" content="<?= e($meta['tipo'] ?? 'website') ?>"/><meta property="og:image" content="<?= e($img) ?>"/>
<meta name="twitter:card" content="summary_large_image"/><meta name="twitter:title" content="<?= e($titulo) ?>"/>
<meta name="twitter:description" content="<?= e($desc) ?>"/><meta name="twitter:image" content="<?= e($img) ?>"/>
<link rel="icon" type="image/png" href="/favicon.png"/>
<?= $meta['extra'] ?? '' ?>
</head><body><a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-heading focus:px-5 focus:py-3 focus:text-background">Saltar al contenido</a>

<header class="sticky top-0 z-40 border-b border-border bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/85">
  <div class="container-page flex h-20 items-center justify-between gap-4 md:h-24">
    <a class="flex shrink-0 items-center" href="/"><img src="/assets/logo.webp" alt="La red para todos — inicio" width="1254" height="1254" class="h-16 w-auto md:h-20"></a>
    <nav aria-label="Principal" class="hidden lg:block">
      <ul class="flex items-center gap-1"><?= $navHtml(NAV_LINK) ?></ul>
    </nav>
    <div class="flex items-center gap-2">
      <button type="button" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full text-[0.95rem] font-medium cursor-pointer transition-colors [&amp;_svg]:pointer-events-none [&amp;_svg]:size-4 [&amp;_svg]:shrink-0 text-heading hover:bg-secondary h-11 w-11 lg:hidden" aria-expanded="false" aria-controls="menu-movil" aria-label="Abrir menú"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-menu" aria-hidden="true"><path d="M4 5h16"></path><path d="M4 12h16"></path><path d="M4 19h16"></path></svg></button>
    </div>
  </div>
  <nav id="menu-movil" aria-label="Principal móvil" class="border-t border-border lg:hidden" hidden>
    <ul class="container-page flex flex-col py-3"><?= $navHtml(NAV_LINK_MOVIL) ?></ul>
  </nav>
</header><main id="contenido" tabindex="-1" class="outline-none"><?php
}

/** Cierre de <main>, pie y scripts. */
function publico_pie(string $actual = '', string $scripts = ''): void
{
    $enlaces = [['/', 'Inicio', 'inicio'], ['/blog', 'Artículos', 'blog'], ['/test-puntos-ciegos', 'Test de accesibilidad', 'test'], ['/sobre-mi', 'Sobre mí', 'sobre-mi']];
    ?></main><footer class="mt-24 border-t border-border bg-secondary">
  <div class="container-page grid gap-10 py-16 sm:grid-cols-12 sm:gap-6 lg:gap-12">
    <div class="sm:col-span-12 lg:col-span-6">
      <img src="/assets/logo.webp" alt="La red para todos" width="1254" height="1254" class="h-24 w-auto">
      <p class="mt-6 max-w-sm text-sm">Blog divulgativo sobre accesibilidad web. Esta web se ha diseñado siguiendo las pautas WCAG 2.2 AA. Si encuentras alguna barrera, consulta nuestra <a class="link-inline" href="/declaracion-de-accesibilidad">declaración de accesibilidad</a>.</p>
    </div>
    <nav aria-labelledby="pie-blog" class="home-foot-col">
      <h2 id="pie-blog" class="eyebrow">Blog</h2>
      <ul class="mt-4 space-y-1"><?php foreach ($enlaces as [$href, $texto, $clave]): ?><li><a class="<?= PIE_LINK ?>" href="<?= $href ?>"<?= $clave === $actual ? ' aria-current="page"' : '' ?>><?= $texto ?></a></li><?php endforeach; ?></ul>
    </nav>
    <nav aria-labelledby="pie-legal" class="home-foot-col">
      <h2 id="pie-legal" class="eyebrow">Legal</h2>
      <ul class="mt-4 space-y-1">
        <li><a class="<?= PIE_LINK ?>" href="/aviso-legal">Aviso legal</a></li>
        <li><a class="<?= PIE_LINK ?>" href="/politica-de-privacidad">Política de privacidad</a></li>
        <li><a class="<?= PIE_LINK ?>" href="/politica-de-cookies">Política de cookies</a></li>
        <li><button type="button" class="cc-pie-btn <?= PIE_LINK ?>" data-cc="show-preferencesModal" aria-haspopup="dialog">Configurar cookies</button></li>
        <li><a class="<?= PIE_LINK ?>" href="/declaracion-de-accesibilidad">Declaración de accesibilidad</a></li>
      </ul>
    </nav>
  </div>
  <div class="border-t border-border-strong/60">
    <p class="container-page py-6 text-sm">© <?= date('Y') ?> La red para todos. Todos los derechos reservados.</p>
  </div>
</footer>
<script src="/script.js?v=<?= ASSETS_V ?>"></script>
<?= $scripts ?>
</body></html>
<?php
}

/**
 * Tarjeta de artículo (la misma de la portada y del listado del blog).
 * $nivel: etiqueta del título (h2 en /blog, h3 en la portada).
 */
function tarjeta_articulo(array $a, string $nivel = 'h2', bool $imagenDecorativa = false): string
{
    $url = e(url_articulo($a['slug']));
    $etiqueta = trim(($a['destacado'] ? 'Artículo destacado' : '') . ($a['destacado'] && $a['categoria'] ? ' · ' : '') . ($a['categoria'] ?? ''));
    $img = url_segura((string) $a['imagen']);

    $h = '<article class="grid gap-8 rounded-3xl border border-border bg-card p-6 shadow-soft md:p-8' . ($img !== '' ? ' md:grid-cols-2' : '') . '">';
    if ($img !== '') {
        $alt = $imagenDecorativa ? '' : (string) $a['imagen_alt'];
        $h .= '<figure class="rounded-3xl border border-border bg-secondary p-3 shadow-soft aspect-[4/3]">'
            . '<img src="' . e($img) . '" alt="' . e($alt) . '" class="h-full w-full rounded-2xl object-cover" loading="lazy" decoding="async"/></figure>';
    }
    $h .= '<div class="flex flex-col justify-center">';
    if ($etiqueta !== '') {
        $h .= '<p class="font-mono text-xs uppercase tracking-[0.14em] text-ocre">' . e($etiqueta) . '</p>';
    }
    $h .= '<' . $nivel . ' class="mt-4 text-2xl md:text-3xl"><a class="hover:text-accent-foreground" href="' . $url . '">' . e($a['titulo']) . '</a></' . $nivel . '>';
    if ((string) $a['extracto'] !== '') {
        $h .= '<p class="mt-4">' . e($a['extracto']) . '</p>';
    }
    $h .= '<a class="mt-6 inline-flex min-h-11 items-center gap-2 font-medium text-primary hover:text-primary-hover" aria-hidden="true" tabindex="-1" href="' . $url . '">Leer artículo ' . ICONO_FLECHA . '</a>';
    return $h . '</div></article>';
}

/** Página de error con la plantilla de la web (404 o 503). */
function publico_error(int $codigo): never
{
    http_response_code($codigo);
    $es404 = $codigo === 404;
    publico_cabecera(['titulo' => $es404 ? 'Página no encontrada' : 'Servicio no disponible', 'descripcion' => '']);
    ?>
<div class="container-page py-16 md:py-24">
  <p class="eyebrow"><?= $es404 ? 'Error 404' : 'Error temporal' ?></p>
  <h1 class="mt-4 max-w-3xl text-4xl md:text-6xl"><?= $es404 ? 'No encontramos esta página.' : 'No podemos mostrar los artículos ahora mismo.' ?></h1>
  <p class="mt-6 max-w-2xl text-lg"><?= $es404
      ? 'Puede que la dirección haya cambiado o que el artículo ya no esté publicado.'
      : 'Estamos teniendo un problema técnico. Vuelve a intentarlo dentro de unos minutos.' ?></p>
  <p class="mt-10"><a class="inline-flex min-h-11 items-center gap-2 font-medium text-primary hover:text-primary-hover" href="/blog">Ver todos los artículos <?= ICONO_FLECHA ?></a></p>
  <p><a class="inline-flex min-h-11 items-center gap-2 font-medium text-primary hover:text-primary-hover" href="/">Ir al inicio <?= ICONO_FLECHA ?></a></p>
</div>
<?php
    publico_pie();
    exit;
}

// Si la base de datos falla en una página pública, se muestra la página de error en vez de un 500 en blanco
set_exception_handler(static function (Throwable $e): void {
    error_log('[web] ' . $e);
    if (headers_sent()) {
        return;
    }
    publico_error(503);
});
