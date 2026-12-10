<?php
/*
 * Recibe una imagen del editor y la guarda en la tabla `medios`.
 * Se guarda en la base de datos (no en disco) porque el contenedor se recrea en cada despliegue
 * y los ficheros subidos se perderían.
 * Devuelve JSON: {url, ancho, alto} o {error}.
 */
require __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function responder(array $datos, int $codigo = 200): never
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

const MAX_BYTES = 5 * 1024 * 1024;
const TIPOS_IMAGEN = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
    'image/avif' => 'avif',
];

if (!is_logged_in()) {
    responder(['error' => 'La sesión ha caducado. Guarda tu trabajo en otro sitio y vuelve a iniciar sesión.'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['error' => 'Método no permitido.'], 405);
}
if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
    responder(['error' => 'El formulario ha caducado. Recarga la página.'], 400);
}

$f = $_FILES['imagen'] ?? null;
if (!$f || !is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $codigo = is_array($f) ? (int) $f['error'] : UPLOAD_ERR_NO_FILE;
    $msg = in_array($codigo, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        ? 'La imagen pesa demasiado (máximo 5 MB).'
        : 'No se ha recibido ninguna imagen.';
    responder(['error' => $msg], 400);
}
if ($f['size'] > MAX_BYTES) {
    responder(['error' => 'La imagen pesa demasiado (máximo 5 MB).'], 400);
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
$ext = TIPOS_IMAGEN[$mime] ?? null;
if ($ext === null) {
    responder(['error' => 'Formato no admitido. Usa JPG, PNG, WebP, GIF o AVIF.'], 400);
}

$dim = @getimagesize($f['tmp_name']);
$ancho = (int) ($dim[0] ?? 0);
$alto = (int) ($dim[1] ?? 0);

$nombre = substr(slugify(pathinfo((string) $f['name'], PATHINFO_FILENAME)), 0, 80) ?: 'imagen';
$datos = file_get_contents($f['tmp_name']);

q(
    'INSERT INTO medios (nombre, mime, ancho, alto, tamano, datos) VALUES (?, ?, ?, ?, ?, ?)',
    [$nombre . '.' . $ext, $mime, $ancho ?: null, $alto ?: null, strlen($datos), $datos]
);
$id = (int) db()->insert_id;

responder(['url' => '/media/' . $id . '-' . $nombre . '.' . $ext, 'ancho' => $ancho, 'alto' => $alto]);
