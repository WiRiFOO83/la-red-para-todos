<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/articulos.php';
require __DIR__ . '/includes/layout.php';
require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errores = [];
$erroresBloques = [];

if ($id) {
    $articulo = q_one('SELECT * FROM articulos WHERE id = ?', [$id]);
    if (!$articulo) {
        flash('Ese artículo no existe.', 'error');
        redirect('/admin/');
    }
    $tagsActuales = q_all(
        'SELECT t.nombre FROM tags t JOIN articulo_tag rel ON rel.tag_id = t.id WHERE rel.articulo_id = ? ORDER BY t.nombre',
        [$id]
    );
    $articulo['tags'] = implode(', ', array_column($tagsActuales, 'nombre'));
    $bloques = bloques_desde_contenido($articulo['contenido']);
} else {
    $articulo = articulo_vacio();
    $ultimo = q_one('SELECT autor FROM articulos ORDER BY id DESC LIMIT 1');
    $articulo['autor'] = $ultimo['autor'] ?? '';
    $bloques = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    [$articulo, $bloques, $errores, $erroresBloques] = articulo_desde_post();

    if (!$errores && !$erroresBloques) {
        $slug = unique_slug('articulos', $articulo['slug'] ?: slugify($articulo['titulo']), $id);
        $nulo = static fn(string $v): ?string => $v !== '' ? $v : null;
        $valores = [
            $articulo['titulo'], $slug, $nulo($articulo['extracto']), $articulo['contenido'],
            $nulo($articulo['imagen']), $nulo($articulo['imagen_alt']),
            $articulo['categoria_id'], $articulo['autor'], $articulo['fecha'], $articulo['estado'], $articulo['destacado'],
            $nulo($articulo['meta_titulo']), $nulo($articulo['meta_descripcion']), $nulo($articulo['og_imagen']),
        ];

        db()->begin_transaction();
        try {
            if ($id) {
                q('UPDATE articulos SET titulo = ?, slug = ?, extracto = ?, contenido = ?, imagen = ?, imagen_alt = ?,
                          categoria_id = ?, autor = ?, fecha = ?, estado = ?, destacado = ?,
                          meta_titulo = ?, meta_descripcion = ?, og_imagen = ?
                    WHERE id = ?', [...$valores, $id]);
            } else {
                q('INSERT INTO articulos (titulo, slug, extracto, contenido, imagen, imagen_alt,
                                          categoria_id, autor, fecha, estado, destacado,
                                          meta_titulo, meta_descripcion, og_imagen)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $valores);
                $id = (int) db()->insert_id;
            }
            sync_tags($id, $articulo['tags']);
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollback();
            throw $ex;
        }

        // Deja claro si el artículo se ve ya en la web o no
        if ($articulo['estado'] !== 'publicado') {
            flash('Artículo «' . $articulo['titulo'] . '» guardado como borrador: no aparece en la web hasta que cambies el estado a «Publicado».', 'aviso');
        } elseif (strtotime($articulo['fecha']) > time()) {
            flash('Artículo «' . $articulo['titulo'] . '» programado: aparecerá en la web el ' . date('d/m/Y \a \l\a\s H:i', strtotime($articulo['fecha'])) . '.', 'aviso');
        } else {
            flash('Artículo «' . $articulo['titulo'] . '» guardado y publicado en la web.');
        }
        redirect('/admin/articulo.php?id=' . $id);
    }
}

$categorias = q_all('SELECT id, nombre FROM categorias ORDER BY nombre');
$todosTags = q_all('SELECT nombre FROM tags ORDER BY nombre');
$ts = strtotime((string) $articulo['fecha']);
$fechaInput = $ts ? date('Y-m-d\TH:i', $ts) : '';
$bloquesJson = json_encode($bloques, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

/** Atributos de accesibilidad para un campo con posible error. */
function err_attrs(array $errores, string $campo, string $ayuda = ''): string
{
    $ids = trim($ayuda . (isset($errores[$campo]) ? ' err-' . $campo : ''));
    return (isset($errores[$campo]) ? ' aria-invalid="true"' : '') . ($ids !== '' ? ' aria-describedby="' . $ids . '"' : '');
}
function err_msg(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? '<p class="a-error" id="err-' . $campo . '">' . e($errores[$campo]) . '</p>' : '';
}

admin_header($id ? 'Editar artículo' : 'Nuevo artículo', 'articulos');
?>
<div class="a-toolbar">
  <h1><?= $id ? 'Editar artículo' : 'Nuevo artículo' ?></h1>
  <div class="a-actions">
    <?php if ($id && ($articulo['estado'] ?? '') === 'publicado' && !empty($articulo['slug'])): ?>
      <a class="a-btn a-btn--ghost" href="/blog/<?= e(rawurlencode($articulo['slug'])) ?>" target="_blank" rel="noopener">Ver en la web<span class="sr-only"> (abre en pestaña nueva)</span></a>
    <?php endif; ?>
    <a class="a-btn a-btn--ghost" href="/admin/">← Volver al listado</a>
  </div>
</div>

<?php if ($errores || $erroresBloques): ?>
  <div class="a-alert a-alert--error" role="alert">
    <p>No se ha guardado. Revisa:</p>
    <ul class="a-alert__lista">
      <?php foreach ($errores as $campo => $msg): ?>
        <li><a href="#<?= $campo === 'contenido' ? 'editor-bloques' : e($campo) ?>"><?= e($msg) ?></a></li>
      <?php endforeach; ?>
      <?php foreach ($erroresBloques as $msg): ?>
        <li><?= e($msg) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post" action="/admin/articulo.php<?= $id ? '?id=' . $id : '' ?>" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">

  <div class="a-grid-2">
    <div>
      <div class="a-card">
        <div class="a-field">
          <label for="titulo">Título</label>
          <input class="a-input ed-titulo ed-titulo--h1" id="titulo" name="titulo" type="text" maxlength="255" required value="<?= e($articulo['titulo']) ?>"<?= err_attrs($errores, 'titulo') ?>>
          <?= err_msg($errores, 'titulo') ?>
        </div>

        <div class="a-field">
          <label for="extracto">Extracto</label>
          <textarea class="a-textarea" id="extracto" name="extracto" rows="3"<?= err_attrs($errores, 'extracto', 'extracto-hint') ?>><?= e($articulo['extracto']) ?></textarea>
          <p class="a-hint" id="extracto-hint">Resumen que aparece en la tarjeta del listado del blog. Si no rellenas la meta descripción, también se usa para buscadores y redes.</p>
        </div>
      </div>

      <section id="editor-bloques" class="a-card ed" tabindex="-1" data-campo="contenido-json" aria-labelledby="ed-titulo">
        <h2 id="ed-titulo">Contenido</h2>
        <p class="a-hint">Construye el artículo por bloques. Se publicarán con el mismo estilo que el resto del blog: usa <strong>Vista previa</strong> para comprobarlo.</p>
        <?= err_msg($errores, 'contenido') ?>
        <!-- Ojo: no usar id="contenido", ya lo lleva el <main> de la plantilla -->
        <textarea name="contenido" id="contenido-json" hidden><?= e($bloquesJson) ?></textarea>
        <noscript><p class="a-error">El editor necesita JavaScript activado.</p></noscript>

        <p class="ed-vacio" data-ed-vacio hidden>El artículo aún no tiene contenido. Empieza añadiendo una entradilla o un párrafo.</p>
        <ol class="ed-lista" data-ed-lista aria-label="Bloques del artículo"></ol>

        <div data-ed-barra-casa>
          <div class="ed-barra" data-ed-barra role="group" aria-labelledby="ed-barra-titulo">
            <p class="a-label" id="ed-barra-titulo">Añadir bloque</p>
            <div class="ed-barra__botones">
              <?php foreach (TIPOS_BLOQUE as $tipo => $nombre): ?>
                <button type="button" class="a-btn a-btn--ghost a-btn--sm" data-nuevo="<?= e($tipo) ?>">+ <?= e($nombre) ?></button>
              <?php endforeach; ?>
              <button type="button" class="a-btn a-btn--sm ed-cancelar" data-ed-cancelar hidden>Cancelar</button>
            </div>
          </div>
        </div>
        <p class="sr-only" role="status" data-ed-aviso></p>
      </section>
    </div>

    <div class="a-sidebar">
      <div class="a-card">
        <h2>Publicación</h2>
        <div class="a-field">
          <label for="estado">Estado</label>
          <select class="a-select" id="estado" name="estado">
            <option value="borrador"<?= $articulo['estado'] === 'borrador' ? ' selected' : '' ?>>Borrador</option>
            <option value="publicado"<?= $articulo['estado'] === 'publicado' ? ' selected' : '' ?>>Publicado</option>
          </select>
        </div>
        <div class="ed-check">
          <input type="checkbox" id="destacado" name="destacado" value="1"<?= !empty($articulo['destacado']) ? ' checked' : '' ?> aria-describedby="destacado-hint">
          <label for="destacado">Artículo destacado</label>
        </div>
        <p class="a-hint" id="destacado-hint" style="margin:-.25rem 0 1.25rem">Muestra la etiqueta «Artículo destacado» en el listado del blog.</p>
        <div class="a-field">
          <label for="fecha">Fecha</label>
          <input class="a-input" id="fecha" name="fecha" type="datetime-local" required value="<?= e($fechaInput) ?>"<?= err_attrs($errores, 'fecha') ?>>
          <?= err_msg($errores, 'fecha') ?>
        </div>
        <div class="a-field">
          <label for="autor">Autor</label>
          <input class="a-input" id="autor" name="autor" type="text" maxlength="100" required autocomplete="name" value="<?= e($articulo['autor']) ?>"<?= err_attrs($errores, 'autor') ?>>
          <?= err_msg($errores, 'autor') ?>
        </div>
        <div class="a-field">
          <label for="slug">Slug (URL)</label>
          <input class="a-input" id="slug" name="slug" type="text" maxlength="255" value="<?= e($articulo['slug']) ?>" aria-describedby="slug-hint">
          <p class="a-hint" id="slug-hint">Déjalo vacío para generarlo a partir del título.</p>
        </div>
      </div>

      <div class="a-card">
        <h2>Imagen de portada</h2>
        <p class="a-hint" style="margin-top:0">Aparece en la cabecera del artículo y en su tarjeta del listado. Se recorta para encajar (16:9 en el artículo, 4:3 en el listado).</p>
        <img class="ed-miniatura ed-miniatura--portada" id="imagen-miniatura" alt=""<?= $articulo['imagen'] ? ' src="' . e($articulo['imagen']) . '"' : ' hidden' ?>>
        <div class="ed-subir">
          <input type="file" id="imagen-file" class="sr-only" accept="image/jpeg,image/png,image/webp,image/gif,image/avif"
                 data-subir-a="imagen" data-miniatura="imagen-miniatura" data-estado="imagen-estado">
          <label for="imagen-file" class="a-btn a-btn--ghost a-btn--sm">Subir imagen…</label>
        </div>
        <p class="a-hint" id="imagen-estado" role="status"></p>
        <div class="a-field">
          <label for="imagen">Dirección de la imagen</label>
          <input class="a-input" id="imagen" name="imagen" type="text" maxlength="500" placeholder="/assets/… o https://…" value="<?= e($articulo['imagen']) ?>"<?= err_attrs($errores, 'imagen') ?>>
          <?= err_msg($errores, 'imagen') ?>
        </div>
        <div class="a-field">
          <label for="imagen_alt">Texto alternativo</label>
          <textarea class="a-textarea" id="imagen_alt" name="imagen_alt" rows="2" maxlength="255"<?= err_attrs($errores, 'imagen_alt', 'imagen_alt-hint') ?>><?= e($articulo['imagen_alt']) ?></textarea>
          <p class="a-hint" id="imagen_alt-hint">Obligatorio si hay imagen. Describe lo que se ve.</p>
          <?= err_msg($errores, 'imagen_alt') ?>
        </div>
      </div>

      <div class="a-card">
        <h2>Clasificación</h2>
        <div class="a-field">
          <label for="categoria_id">Categoría</label>
          <select class="a-select" id="categoria_id" name="categoria_id"<?= err_attrs($errores, 'categoria_id') ?>>
            <option value="">Sin categoría</option>
            <?php foreach ($categorias as $c): ?>
              <option value="<?= (int) $c['id'] ?>"<?= (int) $articulo['categoria_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
          <?= err_msg($errores, 'categoria_id') ?>
          <p class="a-hint"><a class="link-inline" href="/admin/categorias.php">Gestionar categorías</a></p>
        </div>

        <div class="a-field">
          <label for="tags">Tags</label>
          <input class="a-input" id="tags" name="tags" type="text" value="<?= e($articulo['tags']) ?>" aria-describedby="tags-hint">
          <p class="a-hint" id="tags-hint">Sepáralos por comas. Los que no existan se crean al guardar.</p>
          <?php if ($todosTags): ?>
            <p class="a-label" id="tags-existentes" style="margin-top:.5rem">Tags existentes</p>
            <ul class="a-chips" aria-labelledby="tags-existentes" data-tags-for="tags">
              <?php foreach ($todosTags as $t): ?>
                <li><button type="button" class="a-chip" aria-pressed="false" data-tag="<?= e($t['nombre']) ?>"><?= e($t['nombre']) ?></button></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>

      <div class="a-card">
        <h2>Buscadores y redes</h2>
        <div class="a-field">
          <label for="meta_titulo">Título SEO</label>
          <input class="a-input" id="meta_titulo" name="meta_titulo" type="text" maxlength="255" value="<?= e($articulo['meta_titulo']) ?>" aria-describedby="meta_titulo-hint">
          <p class="a-hint" id="meta_titulo-hint">Opcional. Si está vacío se usa el título. Se añade «| La red para todos».</p>
        </div>
        <div class="a-field">
          <label for="meta_descripcion">Meta descripción</label>
          <textarea class="a-textarea" id="meta_descripcion" name="meta_descripcion" rows="3" maxlength="300"<?= err_attrs($errores, 'meta_descripcion', 'meta_descripcion-hint') ?>><?= e($articulo['meta_descripcion']) ?></textarea>
          <p class="a-hint" id="meta_descripcion-hint">Opcional, unos 155 caracteres. Si está vacía se usa el extracto.</p>
          <?= err_msg($errores, 'meta_descripcion') ?>
        </div>
        <img class="ed-miniatura ed-miniatura--portada" id="og-miniatura" alt=""<?= $articulo['og_imagen'] ? ' src="' . e($articulo['og_imagen']) . '"' : ' hidden' ?>>
        <div class="ed-subir">
          <input type="file" id="og-file" class="sr-only" accept="image/jpeg,image/png,image/webp"
                 data-subir-a="og_imagen" data-miniatura="og-miniatura" data-estado="og-estado">
          <label for="og-file" class="a-btn a-btn--ghost a-btn--sm">Subir imagen para redes…</label>
        </div>
        <p class="a-hint" id="og-estado" role="status"></p>
        <div class="a-field">
          <label for="og_imagen">Imagen para redes sociales</label>
          <input class="a-input" id="og_imagen" name="og_imagen" type="text" maxlength="500" value="<?= e($articulo['og_imagen']) ?>"<?= err_attrs($errores, 'og_imagen', 'og_imagen-hint') ?>>
          <p class="a-hint" id="og_imagen-hint">Opcional, idealmente 1200×630 px. Si está vacía se usa la portada.</p>
          <?= err_msg($errores, 'og_imagen') ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Barra fija: siempre visible al final de la pantalla -->
  <div class="a-savebar">
    <p class="a-savebar__estado" data-estado-cambios role="status"></p>
    <div class="a-actions">
      <button type="submit" class="a-btn" data-guardar><?= $id ? 'Guardar cambios' : 'Crear artículo' ?></button>
      <button type="submit" class="a-btn a-btn--ghost" formaction="/admin/vista-previa.php" formtarget="_blank" data-vista-previa>Vista previa<span class="sr-only"> (abre en pestaña nueva, no guarda)</span></button>
    </div>
  </div>
</form>

<?php if ($id): ?>
<div class="a-card" style="margin-top:1.5rem">
  <h2>Zona peligrosa</h2>
  <form method="post" action="/admin/articulo-borrar.php" data-confirm="¿Borrar definitivamente «<?= e($articulo['titulo']) ?>»?">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <button type="submit" class="a-btn a-btn--danger">Borrar este artículo</button>
  </form>
</div>
<?php endif; ?>

<script src="/admin/admin.js?v=20261210-2"></script>
<script src="/admin/editor.js?v=20261210-2"></script>
<?php admin_footer();
