<?php
/*
 * Vista previa del artículo con los estilos reales del blog. No guarda nada.
 * El formulario de articulo.php envía aquí sus datos (botón «Vista previa»).
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/articulos.php';
require __DIR__ . '/includes/render.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/');
}
check_csrf();

[$a, $bloques, $errores, $erroresBloques] = articulo_desde_post();
$avisos = array_merge(array_values($errores), $erroresBloques);

$categoria = null;
if ($a['categoria_id']) {
    $categoria = q_one('SELECT nombre FROM categorias WHERE id = ?', [$a['categoria_id']])['nombre'] ?? null;
}
$titulo = $a['titulo'] !== '' ? $a['titulo'] : 'Artículo sin título';
?><!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Vista previa: <?= e($titulo) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&amp;family=DM+Sans:wght@400;500;600&amp;family=Outfit:wght@500;600;700&amp;display=swap">
  <link rel="stylesheet" href="/styles.css?v=20261208-2">
  <link rel="stylesheet" href="/blog.css?v=20261210-1">
  <link rel="stylesheet" href="/admin/admin.css?v=20261210-2">
  <link rel="icon" type="image/png" href="/favicon.png">
</head>
<body class="admin">
  <div class="vp-banner" role="note">
    <div class="container-page">
      <p><strong>Vista previa</strong>: así se verá el artículo en el blog. Estos cambios aún no se han guardado.</p>
      <?php if ($avisos): ?>
        <p>Antes de guardar tendrás que corregir:</p>
        <ul>
          <?php foreach ($avisos as $msg): ?><li><?= e($msg) ?></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
  <main id="contenido" tabindex="-1" class="outline-none">
    <?= render_articulo(['titulo' => $titulo] + $a, $categoria, $bloques) ?>
  </main>
</body>
</html>
