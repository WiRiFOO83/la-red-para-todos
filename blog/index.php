<?php
/*
 * /blog · Listado de artículos publicados, del más reciente al más antiguo.
 * Filtro por categoría (?categoria=slug), búsqueda (?q=) y paginación (?pagina=N).
 */
declare(strict_types=1);

require __DIR__ . '/../includes/publico.php';

const POR_PAGINA = 10;

$categoria = slugify((string) ($_GET['categoria'] ?? ''));
$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$filtros = ['categoria' => $categoria, 'q' => $q];

$total = contar_publicados($filtros);
$paginas = max(1, (int) ceil($total / POR_PAGINA));
if ($pagina > $paginas) {
    $pagina = $paginas;
}
$articulos = articulos_publicados($filtros, POR_PAGINA, ($pagina - 1) * POR_PAGINA);
$categorias = categorias_con_articulos();

/** URL del listado conservando los filtros. */
function url_listado(string $categoria, string $q, int $pagina = 1): string
{
    $params = array_filter(['categoria' => $categoria, 'q' => $q, 'pagina' => $pagina > 1 ? $pagina : null], static fn($v) => $v !== '' && $v !== null);
    return '/blog' . ($params ? '?' . http_build_query($params) : '');
}

$nombreCategoria = '';
foreach ($categorias as $c) {
    if ($c['slug'] === $categoria) {
        $nombreCategoria = $c['nombre'];
    }
}

$hayFiltro = $categoria !== '' || $q !== '';
$filtrado = $hayFiltro || $pagina > 1;
publico_cabecera([
    'titulo'      => 'Blog sobre Accesibilidad Web, UX y Normativa Digital' . ($nombreCategoria ? ' · ' . $nombreCategoria : '') . ($pagina > 1 ? ' · Página ' . $pagina : ''),
    'descripcion' => 'Artículos, guías y recursos sobre cumplimiento de accesibilidad web, metodología WCAG y diseño inclusivo para empresas.',
    'canonical'   => url_listado($categoria, '', $pagina),
    'extra'       => $q !== '' ? '<meta name="robots" content="noindex, follow"/>' : '',
], 'blog');

const FILTRO_BASE = 'inline-flex min-h-11 items-center cursor-pointer rounded-full border px-4 text-sm font-medium transition-colors';
const FILTRO_ON = 'border-heading bg-heading text-background';
const FILTRO_OFF = 'border-border-strong bg-card text-heading hover:border-primary';
?>
<div class="container-page py-16 md:py-24">
  <p class="eyebrow">Blog</p>
  <h1 class="mt-4 max-w-3xl text-4xl md:text-6xl">Divulgación, usabilidad y cultura accesible.</h1>

  <div class="mt-12 flex flex-col gap-6 border-y border-border py-6 md:flex-row md:items-center md:justify-between">
    <?php if ($categorias): ?>
    <nav aria-label="Filtrar por categoría">
      <ul class="flex flex-wrap gap-2">
        <li><a class="<?= FILTRO_BASE ?> <?= $categoria === '' ? FILTRO_ON : FILTRO_OFF ?>" href="<?= e(url_listado('', $q)) ?>"<?= $categoria === '' ? ' aria-current="page"' : '' ?>>Todas</a></li>
        <?php foreach ($categorias as $c): ?>
          <li><a class="<?= FILTRO_BASE ?> <?= $categoria === $c['slug'] ? FILTRO_ON : FILTRO_OFF ?>" href="<?= e(url_listado($c['slug'], $q)) ?>"<?= $categoria === $c['slug'] ? ' aria-current="page"' : '' ?>><?= e($c['nombre']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <?php endif; ?>

    <form method="get" action="/blog" role="search" class="relative md:w-80">
      <?php if ($categoria !== ''): ?><input type="hidden" name="categoria" value="<?= e($categoria) ?>"><?php endif; ?>
      <label for="blog-search" class="sr-only">Buscar artículos</label>
      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2" aria-hidden="true"><path d="m21 21-4.34-4.34"></path><circle cx="11" cy="11" r="8"></circle></svg>
      <input id="blog-search" name="q" type="search" placeholder="Buscar artículos" class="min-h-11 w-full rounded-full border border-input bg-card py-2 pl-11 pr-4 text-base text-heading placeholder:text-foreground/80" value="<?= e($q) ?>" enterkeyhint="search"/>
    </form>
  </div>

  <?php if ($filtrado): ?>
    <p class="mt-8 text-sm" role="status">
      <?= $total === 0 ? 'No hay artículos' : ($total === 1 ? '1 artículo' : $total . ' artículos') ?><?=
        $nombreCategoria ? ' en «' . e($nombreCategoria) . '»' : '' ?><?=
        $q !== '' ? ' que coinciden con «' . e($q) . '»' : '' ?><?=
        $paginas > 1 ? ' · página ' . $pagina . ' de ' . $paginas : '' ?>.
      <?php if ($hayFiltro): ?><a class="link-inline" href="/blog">Ver todos</a><?php endif; ?>
    </p>
  <?php endif; ?>

  <?php if ($articulos): ?>
    <ul class="mt-12 grid gap-8">
      <?php foreach ($articulos as $a): ?>
        <li><?= tarjeta_articulo($a, 'h2') ?></li>
      <?php endforeach; ?>
    </ul>
  <?php elseif ($hayFiltro): ?>
    <p class="mt-12 text-lg">No hay artículos que coincidan con tu búsqueda. Prueba con otras palabras o <a class="link-inline" href="/blog">mira todos los artículos</a>.</p>
  <?php else: ?>
    <p class="mt-12 text-lg">Todavía no hay artículos publicados. Vuelve pronto.</p>
  <?php endif; ?>

  <?php if ($paginas > 1): ?>
    <nav aria-label="Páginas del blog" class="mt-12 flex flex-wrap items-center justify-between gap-4 border-t border-border pt-6">
      <?php if ($pagina > 1): ?>
        <a class="inline-flex min-h-11 items-center gap-2 font-medium text-primary hover:text-primary-hover" href="<?= e(url_listado($categoria, $q, $pagina - 1)) ?>" rel="prev">← Artículos más recientes</a>
      <?php else: ?><span></span><?php endif; ?>
      <p class="text-sm">Página <?= $pagina ?> de <?= $paginas ?></p>
      <?php if ($pagina < $paginas): ?>
        <a class="inline-flex min-h-11 items-center gap-2 font-medium text-primary hover:text-primary-hover" href="<?= e(url_listado($categoria, $q, $pagina + 1)) ?>" rel="next">Artículos anteriores →</a>
      <?php else: ?><span></span><?php endif; ?>
    </nav>
  <?php endif; ?>
</div>
<?php publico_pie('blog');
