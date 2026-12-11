<?php
/*
 * API para crear artículos nuevos desde fuera del panel (por ejemplo, desde una IA).
 *
 *   POST /api/articulos   cuerpo JSON (ver la sección «API para crear artículos» del README.md)
 *
 * - Solo crea artículos: no edita ni borra.
 * - Todo entra como BORRADOR: se revisa y se publica desde el panel.
 * - Autenticación con el mismo usuario y contraseña del panel (ADMIN_USER / ADMIN_PASS),
 *   en los campos "usuario" y "password" del JSON o con la cabecera Authorization: Basic.
 */
declare(strict_types=1);

require __DIR__ . '/../admin/includes/core.php';
require __DIR__ . '/../admin/includes/articulos.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

function api_responder(array $datos, int $codigo = 200): never
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

set_exception_handler(static function (Throwable $e): void {
    error_log('[api] ' . $e);
    if ($e instanceof DbNoDisponible) {
        api_responder(['ok' => false, 'error' => 'La base de datos no está disponible. Inténtalo más tarde.'], 503);
    }
    api_responder(['ok' => false, 'error' => 'Error inesperado del servidor. Revisa los logs del contenedor.'], 500);
});

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    api_responder(['ok' => false, 'error' => 'Usa POST con un JSON para crear un artículo. Formato: sección «API para crear artículos» del README del repositorio.'], 405);
}

// Con la contraseña por defecto del repositorio (público) la API no se abre
if (ADMIN_PASS === '1234') {
    api_responder(['ok' => false, 'error' => 'API desactivada: configura ADMIN_PASS en el servidor.'], 503);
}

// ── Cuerpo ────────────────────────────────────────────────────────────────
$datos = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($datos) || array_is_list($datos)) {
    api_responder(['ok' => false, 'error' => 'El cuerpo debe ser un objeto JSON válido (Content-Type: application/json).'], 400);
}

// ── Autenticación ─────────────────────────────────────────────────────────
$usuario = is_string($datos['usuario'] ?? null) ? $datos['usuario'] : '';
$password = is_string($datos['password'] ?? null) ? $datos['password'] : '';
$cabecera = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
if ($usuario === '' && preg_match('/^Basic\s+(\S+)$/i', $cabecera, $m)) {
    [$usuario, $password] = array_pad(explode(':', (string) base64_decode($m[1], true), 2), 2, '');
}
if (!hash_equals(ADMIN_USER, trim($usuario)) || !hash_equals(ADMIN_PASS, $password)) {
    sleep(2); // frena los intentos por fuerza bruta
    header('WWW-Authenticate: Basic realm="La red para todos", charset="UTF-8"');
    api_responder(['ok' => false, 'error' => 'Usuario o contraseña incorrectos.'], 401);
}
unset($datos['usuario'], $datos['password'], $password);

// ── Adaptar el JSON al formato del panel ─────────────────────────────────
$avisos = [];
$errores = [];

$bloques = $datos['bloques'] ?? $datos['contenido'] ?? null;
if (!is_array($bloques) || !array_is_list($bloques)) {
    $errores['bloques'] = 'Envía "bloques" como una lista de bloques: [{"tipo": "parrafo", "texto": "…"}, …].';
    $bloques = [];
} else {
    foreach ($bloques as $i => $b) {
        $tipo = is_array($b) ? (string) ($b['tipo'] ?? '') : '';
        if (!isset(TIPOS_BLOQUE[$tipo])) {
            $errores['bloque_' . ($i + 1)] = 'Bloque ' . ($i + 1) . ': tipo «' . $tipo . '» desconocido. Tipos válidos: '
                . implode(', ', array_keys(TIPOS_BLOQUE)) . '.';
        }
    }
}

// Tags: lista o texto separado por comas
if (is_array($datos['tags'] ?? null)) {
    $datos['tags'] = implode(', ', array_filter($datos['tags'], 'is_string'));
}

// Categoría: por slug, nombre o id. Si no existe, error con la lista de las válidas.
$categoria = $datos['categoria'] ?? $datos['categoria_id'] ?? null;
$datos['categoria_id'] = null;
if (is_scalar($categoria) && trim((string) $categoria) !== '') {
    $c = trim((string) $categoria);
    $fila = q_one('SELECT id FROM categorias WHERE id = ? OR slug = ? OR LOWER(nombre) = LOWER(?) LIMIT 1',
        [ctype_digit($c) ? $c : '0', slugify($c), $c]);
    if ($fila) {
        $datos['categoria_id'] = $fila['id'];
    } else {
        $validas = array_map(
            static fn(array $f): string => $f['slug'] . ' (' . $f['nombre'] . ')',
            q_all('SELECT slug, nombre FROM categorias ORDER BY nombre')
        );
        $errores['categoria'] = 'La categoría «' . $c . '» no existe. Categorías válidas: '
            . ($validas ? implode(', ', $validas) : 'ninguna todavía (envía el artículo sin categoría)') . '.';
    }
}

// Autor: si no se indica, el del último artículo
if (!is_string($datos['autor'] ?? null) || trim($datos['autor']) === '') {
    $ultimo = q_one('SELECT autor FROM articulos ORDER BY id DESC LIMIT 1');
    $datos['autor'] = $ultimo['autor'] ?? '';
}

// Fecha: si no se indica, ahora
if (!is_string($datos['fecha'] ?? null) || trim($datos['fecha']) === '') {
    $datos['fecha'] = date('Y-m-d H:i:s');
}

// Siempre borrador
if (($datos['estado'] ?? 'borrador') !== 'borrador') {
    $avisos[] = 'La API solo crea borradores: publícalo desde el panel cuando lo revises.';
}
$datos['estado'] = 'borrador';

[$articulo, $bloquesLimpios, $erroresCampos, $erroresBloques] = articulo_desde_datos($datos, $bloques);
if (isset($erroresCampos['contenido']) && isset($errores['bloques'])) {
    unset($erroresCampos['contenido']);
}
$errores += $erroresCampos;

if ($errores || $erroresBloques) {
    api_responder([
        'ok'      => false,
        'error'   => 'No se ha creado el artículo. Corrige estos errores y vuelve a enviarlo.',
        'errores' => array_values(array_merge($errores, $erroresBloques)),
    ], 422);
}

if (count($bloquesLimpios) < count($bloques)) {
    $avisos[] = 'Se han descartado ' . (count($bloques) - count($bloquesLimpios)) . ' bloques vacíos.';
}

$id = guardar_articulo(0, $articulo);
$slug = (string) (q_one('SELECT slug FROM articulos WHERE id = ?', [$id])['slug'] ?? '');

api_responder([
    'ok'           => true,
    'id'           => $id,
    'titulo'       => $articulo['titulo'],
    'slug'         => $slug,
    'estado'       => 'borrador',
    'url_editar'   => SITE_URL . '/admin/articulo.php?id=' . $id,
    'url_publica'  => SITE_URL . '/blog/' . $slug,
    'mensaje'      => 'Artículo creado como borrador. Revísalo y publícalo desde el panel; hasta entonces url_publica no funciona.',
    'avisos'       => $avisos,
], 201);
