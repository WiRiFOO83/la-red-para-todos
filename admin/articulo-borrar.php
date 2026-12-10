<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/');
}
check_csrf();

$id = (int) ($_POST['id'] ?? 0);
$articulo = q_one('SELECT titulo FROM articulos WHERE id = ?', [$id]);

if ($articulo) {
    // articulo_tag se limpia solo por ON DELETE CASCADE
    q('DELETE FROM articulos WHERE id = ?', [$id]);
    flash('Artículo «' . $articulo['titulo'] . '» borrado.');
} else {
    flash('Ese artículo ya no existe.', 'error');
}
redirect('/admin/');
