<?php
/*
 * /blog/{slug} · Página de un artículo publicado.
 * nginx reescribe /blog/mi-articulo → /blog/articulo.php?slug=mi-articulo
 *
 * Si el artículo no está en la base de datos pero existe su versión estática antigua
 * (blog/{slug}/index.html), se sirve esa: así ninguna URL se rompe mientras se migran.
 */
declare(strict_types=1);

require __DIR__ . '/../includes/publico.php';

$slug = (string) ($_GET['slug'] ?? '');
if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
    publico_error(404);
}

$a = articulo_publicado($slug);

if (!$a) {
    $estatica = __DIR__ . '/' . $slug . '/index.html';
    if (is_file($estatica)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($estatica);
        exit;
    }
    publico_error(404);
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
