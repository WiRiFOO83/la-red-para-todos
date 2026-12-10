<?php
/*
 * /blog/{slug} · Página de un artículo publicado.
 * nginx reescribe /blog/mi-articulo → /blog/articulo.php?slug=mi-articulo
 */
declare(strict_types=1);

require __DIR__ . '/../includes/publico.php';

/*
 * URLs antiguas → slug actual (redirección 301). Solo se usan si el slug antiguo
 * no existe en la base de datos, así que no hay bucles aunque se recupere un slug.
 */
const REDIRECCIONES = [
    // Artículo que era estático antes del blog dinámico
    'web-perdiendo-clientes-incumpliendo-ley-accesibilidad' => 'esta-tu-web-perdiendo-clientes-e-incumpliendo-la-ley-de-accesibilidad-sin-que-nadie-te-lo-haya-dicho',
];

$slug = (string) ($_GET['slug'] ?? '');
if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
    publico_error(404);
}

$a = articulo_publicado($slug);

if (!$a) {
    if (isset(REDIRECCIONES[$slug])) {
        header('Location: ' . url_articulo(REDIRECCIONES[$slug]), true, 301);
        exit;
    }
    publico_error(404);
}

// /blog/mi-articulo/ → /blog/mi-articulo (una sola URL por artículo)
if (str_ends_with(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/')) {
    header('Location: ' . url_articulo($a['slug']), true, 301);
    exit;
}

$bloques = bloques_desde_contenido($a['contenido']);
$url = url_articulo($a['slug']);
$descripcion = (string) ($a['meta_descripcion'] ?: $a['extracto']);
$imagenRedes = (string) ($a['og_imagen'] ?: $a['imagen']);

// Datos estructurados para buscadores
$jsonLd = [
    '@context'         => 'https://schema.org',
    '@type'            => 'BlogPosting',
    'headline'         => $a['titulo'],
    'description'      => $descripcion,
    'datePublished'    => date('c', strtotime($a['fecha'])),
    'dateModified'     => date('c', strtotime($a['actualizado_en'])),
    'author'           => ['@type' => 'Person', 'name' => $a['autor']],
    'publisher'        => ['@type' => 'Organization', 'name' => SITIO, 'logo' => ['@type' => 'ImageObject', 'url' => url_absoluta('/assets/logo.webp')]],
    'mainEntityOfPage' => url_absoluta($url),
    'inLanguage'       => 'es',
];
if ($a['imagen']) {
    $jsonLd['image'] = url_absoluta($a['imagen']);
}
if ($a['categoria']) {
    $jsonLd['articleSection'] = $a['categoria'];
}
$extra = '<link rel="stylesheet" href="/blog.css?v=' . BLOG_CSS_V . '"/>'
    . '<meta property="article:published_time" content="' . e(date('c', strtotime($a['fecha']))) . '"/>'
    . '<script type="application/ld+json">'
    . json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)
    . '</script>';

publico_cabecera([
    'titulo'      => $a['meta_titulo'] ?: $a['titulo'],
    'descripcion' => $descripcion,
    'imagen'      => $imagenRedes,
    'tipo'        => 'article',
    'canonical'   => $url,
    'extra'       => $extra,
]);

echo render_articulo($a, $a['categoria'], $bloques);

publico_pie();
