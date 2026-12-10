<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_login();

$editarId = (int) ($_GET['editar'] ?? 0);
$form = ['id' => 0, 'nombre' => ''];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $accion = $_POST['accion'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($accion === 'borrar') {
        $tag = q_one('SELECT nombre FROM tags WHERE id = ?', [$id]);
        if ($tag) {
            q('DELETE FROM tags WHERE id = ?', [$id]); // se quita de los artículos por ON DELETE CASCADE
            flash('Tag «' . $tag['nombre'] . '» borrado.');
        }
        redirect('/admin/tags.php');
    }

    $form = ['id' => $id, 'nombre' => trim(preg_replace('/\s+/', ' ', (string) ($_POST['nombre'] ?? '')))];
    $slug = slugify($form['nombre']);

    if ($form['nombre'] === '' || $slug === '') {
        $error = 'Escribe un nombre para el tag (con al menos una letra o número).';
    } elseif (str_contains($form['nombre'], ',')) {
        $error = 'El nombre de un tag no puede llevar comas.';
    } elseif (mb_strlen($form['nombre']) > 60) {
        $error = 'El nombre no puede pasar de 60 caracteres.';
    } elseif (q_one('SELECT id FROM tags WHERE slug = ? AND id <> ?', [$slug, $id])) {
        $error = 'Ya existe un tag con ese nombre.';
    } else {
        if ($id) {
            q('UPDATE tags SET nombre = ?, slug = ? WHERE id = ?', [$form['nombre'], $slug, $id]);
            flash('Tag «' . $form['nombre'] . '» actualizado.');
        } else {
            q('INSERT INTO tags (nombre, slug) VALUES (?, ?)', [$form['nombre'], $slug]);
            flash('Tag «' . $form['nombre'] . '» creado.');
        }
        redirect('/admin/tags.php');
    }
    $editarId = $id;
} elseif ($editarId) {
    $form = q_one('SELECT id, nombre FROM tags WHERE id = ?', [$editarId]) ?? $form;
    $editarId = (int) $form['id'];
}

$tags = q_all(
    'SELECT t.id, t.nombre, t.slug, COUNT(rel.articulo_id) AS total
       FROM tags t LEFT JOIN articulo_tag rel ON rel.tag_id = t.id
      GROUP BY t.id, t.nombre, t.slug
      ORDER BY t.nombre'
);

admin_header('Tags', 'tags');
?>
<h1>Tags</h1>

<div class="a-grid-2">
  <div class="a-card">
    <?php if (!$tags): ?>
      <p>Aún no hay tags. Puedes crearlos aquí o escribiéndolos directamente al editar un artículo.</p>
    <?php else: ?>
    <div class="a-table-wrap">
      <table class="a-table">
        <caption class="a-muted"><?= count($tags) ?> <?= count($tags) === 1 ? 'tag' : 'tags' ?></caption>
        <thead>
          <tr><th scope="col">Nombre</th><th scope="col">Slug</th><th scope="col">Artículos</th><th scope="col"><span class="sr-only">Acciones</span></th></tr>
        </thead>
        <tbody>
          <?php foreach ($tags as $t): ?>
          <tr>
            <td><strong><?= e($t['nombre']) ?></strong></td>
            <td><code><?= e($t['slug']) ?></code></td>
            <td><?= (int) $t['total'] ?></td>
            <td>
              <div class="a-actions">
                <a class="a-btn a-btn--ghost a-btn--sm" href="/admin/tags.php?editar=<?= (int) $t['id'] ?>">Editar<span class="sr-only"> <?= e($t['nombre']) ?></span></a>
                <form method="post" action="/admin/tags.php"
                      data-confirm="¿Borrar el tag «<?= e($t['nombre']) ?>»?<?= $t['total'] ? ' Se quitará de ' . (int) $t['total'] . ' artículo(s).' : '' ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="accion" value="borrar">
                  <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                  <button type="submit" class="a-btn a-btn--danger a-btn--sm">Borrar<span class="sr-only"> <?= e($t['nombre']) ?></span></button>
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
    <h2><?= $editarId ? 'Editar tag' : 'Nuevo tag' ?></h2>
    <?php if ($error): ?><div class="a-alert a-alert--error" role="alert" id="err-nombre"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="/admin/tags.php" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="accion" value="guardar">
      <input type="hidden" name="id" value="<?= (int) $editarId ?>">
      <div class="a-field">
        <label for="nombre">Nombre</label>
        <input class="a-input" id="nombre" name="nombre" type="text" maxlength="60" required value="<?= e($form['nombre']) ?>"<?= $error ? ' aria-invalid="true" aria-describedby="err-nombre" autofocus' : '' ?>>
      </div>
      <div class="a-actions">
        <button type="submit" class="a-btn"><?= $editarId ? 'Guardar cambios' : 'Crear tag' ?></button>
        <?php if ($editarId): ?><a class="a-btn a-btn--ghost" href="/admin/tags.php">Cancelar</a><?php endif; ?>
      </div>
    </form>
  </div>
</div>
<script src="/admin/admin.js?v=20261210-1"></script>
<?php admin_footer();
