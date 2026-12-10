<?php
/** Cabecera común del panel. $active: articulos | categorias | tags */
function admin_header(string $title, string $active = ''): void
{
    $links = [
        'articulos'  => ['/admin/', 'Artículos'],
        'categorias' => ['/admin/categorias.php', 'Categorías'],
        'tags'       => ['/admin/tags.php', 'Tags'],
    ];
    ?><!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · Admin · La red para todos</title>
  <link rel="preload" href="/assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin="anonymous"><link rel="stylesheet" href="/assets/fonts/fonts.css?v=20261210-1">
  <link rel="stylesheet" href="/styles.css?v=20261208-2">
  <link rel="stylesheet" href="/admin/admin.css?v=20261210-4">
  <link rel="icon" type="image/png" href="/favicon.png">
</head>
<body class="admin">
<a href="#contenido" class="a-skip">Saltar al contenido</a>
<?php if (is_logged_in()): ?>
<header class="a-header">
  <div class="container-page a-header__inner">
    <a href="/admin/" class="a-brand"><img src="/assets/logo.webp" alt="" width="1254" height="1254"><span>Panel de administración</span></a>
    <nav aria-label="Administración">
      <ul class="a-nav">
        <?php foreach ($links as $key => [$href, $label]): ?>
          <li><a href="<?= e($href) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
        <li><a href="/" target="_blank" rel="noopener">Ver web<span class="sr-only"> (abre en pestaña nueva)</span></a></li>
        <li>
          <form method="post" action="/admin/logout.php">
            <?= csrf_field() ?>
            <button type="submit" class="a-linkbtn">Cerrar sesión</button>
          </form>
        </li>
      </ul>
    </nav>
  </div>
</header>
<?php endif; ?>
<main id="contenido" tabindex="-1" class="container-page a-main">
<?php
    $flash = take_flash();
    if ($flash): ?>
  <div class="a-alert a-alert--<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['msg']) ?></div>
<?php endif;
}

function admin_footer(): void
{
    ?>
</main>
</body>
</html>
<?php
}
