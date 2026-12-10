<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_login();

$buscar = trim((string) ($_GET['q'] ?? ''));
$categoriaFiltro = (int) ($_GET['categoria'] ?? 0);

$where = [];
$params = [];
if ($buscar !== '') {
    $where[] = 'a.titulo LIKE ?';
    $params[] = '%' . $buscar . '%';
}
if ($categoriaFiltro > 0) {
    $where[] = 'a.categoria_id = ?';
    $params[] = $categoriaFiltro;
}

$articulos = q_all(
    'SELECT a.id, a.titulo, a.slug, a.autor, a.fecha, a.estado, a.destacado, MAX(c.nombre) AS categoria,
            GROUP_CONCAT(t.nombre ORDER BY t.nombre SEPARATOR ", ") AS tags
       FROM articulos a
       LEFT JOIN categorias c ON c.id = a.categoria_id
       LEFT JOIN articulo_tag rel ON rel.articulo_id = a.id
       LEFT JOIN tags t ON t.id = rel.tag_id
     ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
      GROUP BY a.id
      ORDER BY a.fecha DESC, a.id DESC',
    $params
);
$categorias = q_all('SELECT id, nombre FROM categorias ORDER BY nombre');

admin_header('Artículos', 'articulos');
?>
<div class="a-toolbar">
  <h1>Artículos</h1>
  <a class="a-btn" href="/admin/articulo.php">+ Nuevo artículo</a>
</div>

<form method="get" action="/admin/" class="a-card a-inline-form" role="search" aria-label="Filtrar artículos">
  <div class="a-field">
    <label for="q">Buscar por título</label>
    <input class="a-input" type="search" id="q" name="q" value="<?= e($buscar) ?>">
  </div>
  <div class="a-field">
    <label for="categoria">Categoría</label>
    <select class="a-select" id="categoria" name="categoria">
      <option value="0">Todas</option>
      <?php foreach ($categorias as $c): ?>
        <option value="<?= (int) $c['id'] ?>"<?= $categoriaFiltro === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nombre']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="a-actions">
    <button type="submit" class="a-btn a-btn--ghost">Filtrar</button>
    <?php if ($buscar !== '' || $categoriaFiltro): ?><a class="a-btn a-btn--ghost" href="/admin/">Quitar filtros</a><?php endif; ?>
  </div>
</form>

<div class="a-card">
  <?php if (!$articulos): ?>
    <p>No hay artículos<?= ($buscar !== '' || $categoriaFiltro) ? ' que coincidan con el filtro' : ' todavía' ?>.</p>
  <?php else: ?>
  <div class="a-table-wrap">
    <table class="a-table">
      <caption class="a-muted"><?= count($articulos) ?> <?= count($articulos) === 1 ? 'artículo' : 'artículos' ?></caption>
      <thead>
        <tr>
          <th scope="col">Título</th>
          <th scope="col">Categoría</th>
          <th scope="col">Tags</th>
          <th scope="col">Autor</th>
          <th scope="col">Fecha</th>
          <th scope="col">Estado</th>
          <th scope="col"><span class="sr-only">Acciones</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($articulos as $a): ?>
        <tr>
          <td><strong><a href="/admin/articulo.php?id=<?= (int) $a['id'] ?>"><?= e($a['titulo']) ?></a></strong><?php if ($a['destacado']): ?> <span class="a-badge a-badge--borrador">Destacado</span><?php endif; ?></td>
          <td><?= $a['categoria'] !== null ? e($a['categoria']) : '<span class="a-muted">Sin categoría</span>' ?></td>
          <td><?= $a['tags'] ? e($a['tags']) : '<span class="a-muted">—</span>' ?></td>
          <td><?= e($a['autor']) ?></td>
          <td><time datetime="<?= e(date('c', strtotime($a['fecha']))) ?>"><?= e(date('d/m/Y', strtotime($a['fecha']))) ?></time></td>
          <td>
            <?php if ($a['estado'] !== 'publicado'): ?>
              <span class="a-badge a-badge--borrador">Borrador</span><br><span class="a-muted">No se ve en la web</span>
            <?php elseif (strtotime($a['fecha']) > time()): ?>
              <span class="a-badge a-badge--programado">Programado</span><br><span class="a-muted">Se verá el <?= e(date('d/m/Y H:i', strtotime($a['fecha']))) ?></span>
            <?php else: ?>
              <span class="a-badge a-badge--publicado">Publicado</span>
            <?php endif; ?>
          </td>
          <td>
            <div class="a-actions">
              <a class="a-btn a-btn--ghost a-btn--sm" href="/admin/articulo.php?id=<?= (int) $a['id'] ?>">Editar<span class="sr-only"> «<?= e($a['titulo']) ?>»</span></a>
              <?php if ($a['estado'] === 'publicado'): ?>
                <a class="a-btn a-btn--ghost a-btn--sm" href="/blog/<?= e(rawurlencode($a['slug'])) ?>" target="_blank" rel="noopener">Ver<span class="sr-only"> «<?= e($a['titulo']) ?>» en la web (abre en pestaña nueva)</span></a>
              <?php endif; ?>
              <form method="post" action="/admin/articulo-borrar.php" data-confirm="¿Borrar definitivamente «<?= e($a['titulo']) ?>»?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                <button type="submit" class="a-btn a-btn--danger a-btn--sm">Borrar<span class="sr-only"> «<?= e($a['titulo']) ?>»</span></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<script src="/admin/admin.js?v=20261210-1"></script>
<?php admin_footer();
