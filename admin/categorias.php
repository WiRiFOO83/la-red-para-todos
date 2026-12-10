<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_login();

$editarId = (int) ($_GET['editar'] ?? 0);
$form = ['id' => 0, 'nombre' => '', 'slug' => '', 'descripcion' => ''];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $accion = $_POST['accion'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($accion === 'borrar') {
        $cat = q_one('SELECT nombre FROM categorias WHERE id = ?', [$id]);
        if ($cat) {
            q('DELETE FROM categorias WHERE id = ?', [$id]); // los artículos quedan "Sin categoría"
            flash('Categoría «' . $cat['nombre'] . '» borrada.');
        }
        redirect('/admin/categorias.php');
    }

    $form = [
        'id'          => $id,
        'nombre'      => trim((string) ($_POST['nombre'] ?? '')),
        'slug'        => slugify((string) ($_POST['slug'] ?? '')),
        'descripcion' => trim((string) ($_POST['descripcion'] ?? '')),
    ];

    if ($form['nombre'] === '') {
        $error = 'Escribe un nombre para la categoría.';
    } elseif (mb_strlen($form['nombre']) > 100) {
        $error = 'El nombre no puede pasar de 100 caracteres.';
    } else {
        $slug = unique_slug('categorias', $form['slug'] ?: slugify($form['nombre']), $id);
        $desc = $form['descripcion'] !== '' ? mb_substr($form['descripcion'], 0, 255) : null;
        if ($id) {
            q('UPDATE categorias SET nombre = ?, slug = ?, descripcion = ? WHERE id = ?', [$form['nombre'], $slug, $desc, $id]);
            flash('Categoría «' . $form['nombre'] . '» actualizada.');
        } else {
            q('INSERT INTO categorias (nombre, slug, descripcion) VALUES (?, ?, ?)', [$form['nombre'], $slug, $desc]);
            flash('Categoría «' . $form['nombre'] . '» creada.');
        }
        redirect('/admin/categorias.php');
    }
    $editarId = $id;
} elseif ($editarId) {
    $form = q_one('SELECT id, nombre, slug, descripcion FROM categorias WHERE id = ?', [$editarId]) ?? $form;
    $editarId = (int) $form['id'];
}

$categorias = q_all(
    'SELECT c.id, c.nombre, c.slug, c.descripcion, COUNT(a.id) AS total
       FROM categorias c LEFT JOIN articulos a ON a.categoria_id = c.id
      GROUP BY c.id, c.nombre, c.slug, c.descripcion
      ORDER BY c.nombre'
);

admin_header('Categorías', 'categorias');
?>
<h1>Categorías</h1>

<div class="a-grid-2">
  <div class="a-card">
    <?php if (!$categorias): ?>
      <p>Aún no hay categorías. Crea la primera con el formulario.</p>
    <?php else: ?>
    <div class="a-table-wrap">
      <table class="a-table">
        <caption class="a-muted"><?= count($categorias) ?> <?= count($categorias) === 1 ? 'categoría' : 'categorías' ?></caption>
        <thead>
          <tr><th scope="col">Nombre</th><th scope="col">Slug</th><th scope="col">Artículos</th><th scope="col"><span class="sr-only">Acciones</span></th></tr>
        </thead>
        <tbody>
          <?php foreach ($categorias as $c): ?>
          <tr>
            <td><strong><?= e($c['nombre']) ?></strong><?php if ($c['descripcion']): ?><br><span class="a-muted"><?= e($c['descripcion']) ?></span><?php endif; ?></td>
            <td><code><?= e($c['slug']) ?></code></td>
            <td><a class="link-inline" href="/admin/?categoria=<?= (int) $c['id'] ?>"><?= (int) $c['total'] ?><span class="sr-only"> artículos en <?= e($c['nombre']) ?></span></a></td>
            <td>
              <div class="a-actions">
                <a class="a-btn a-btn--ghost a-btn--sm" href="/admin/categorias.php?editar=<?= (int) $c['id'] ?>">Editar<span class="sr-only"> <?= e($c['nombre']) ?></span></a>
                <form method="post" action="/admin/categorias.php"
                      data-confirm="¿Borrar la categoría «<?= e($c['nombre']) ?>»?<?= $c['total'] ? ' Sus ' . (int) $c['total'] . ' artículo(s) quedarán sin categoría.' : '' ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="accion" value="borrar">
                  <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                  <button type="submit" class="a-btn a-btn--danger a-btn--sm">Borrar<span class="sr-only"> <?= e($c['nombre']) ?></span></button>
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

  <div class="a-card">
    <h2><?= $editarId ? 'Editar categoría' : 'Nueva categoría' ?></h2>
    <?php if ($error): ?><div class="a-alert a-alert--error" role="alert" id="err-nombre"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="/admin/categorias.php" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="accion" value="guardar">
      <input type="hidden" name="id" value="<?= (int) $editarId ?>">
      <div class="a-field">
        <label for="nombre">Nombre</label>
        <input class="a-input" id="nombre" name="nombre" type="text" maxlength="100" required value="<?= e($form['nombre']) ?>"<?= $error ? ' aria-invalid="true" aria-describedby="err-nombre" autofocus' : '' ?>>
      </div>
      <div class="a-field">
        <label for="slug">Slug</label>
        <input class="a-input" id="slug" name="slug" type="text" maxlength="120" value="<?= e($form['slug']) ?>" aria-describedby="cat-slug-hint">
        <p class="a-hint" id="cat-slug-hint">Opcional: se genera a partir del nombre.</p>
      </div>
      <div class="a-field">
        <label for="descripcion">Descripción</label>
        <textarea class="a-textarea" id="descripcion" name="descripcion" maxlength="255" rows="3"><?= e($form['descripcion']) ?></textarea>
      </div>
      <div class="a-actions">
        <button type="submit" class="a-btn"><?= $editarId ? 'Guardar cambios' : 'Crear categoría' ?></button>
        <?php if ($editarId): ?><a class="a-btn a-btn--ghost" href="/admin/categorias.php">Cancelar</a><?php endif; ?>
      </div>
    </form>
  </div>
</div>
<script src="/admin/admin.js?v=20261210-1"></script>
<?php admin_footer();
