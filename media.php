<?php
/*
 * Sirve las imágenes subidas desde el panel (tabla `medios`).
 * nginx reescribe /media/12-nombre.webp → /media.php?id=12
 */
declare(strict_types=1);

require __DIR__ . '/admin/includes/core.php';

$id = (int) ($_GET['id'] ?? 0);
$m = $id > 0 ? q_one('SELECT mime, datos FROM medios WHERE id = ?', [$id]) : null;

if (!$m) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Imagen no encontrada');
}

header('Content-Type: ' . $m['mime']);
header('Content-Length: ' . strlen($m['datos']));
header('Cache-Control: public, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');
echo $m['datos'];
