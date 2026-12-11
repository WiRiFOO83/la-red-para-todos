<?php
/*
 * Modelo del artículo: el contenido se guarda como una lista de bloques en JSON
 * (columna articulos.contenido) y se convierte a HTML con render.php.
 *
 * Tipos de bloque:
 *   entradilla {texto}            párrafo de apertura, en tamaño grande
 *   parrafo    {texto}            uno o varios párrafos (separados por línea en blanco)
 *   h2         {texto}            abre una sección con línea superior
 *   h3         {texto}            subtítulo dentro de la sección
 *   lista      {estilo: ul|ol, items: []}
 *   imagen     {src, alt, decorativa, pie, ancho, alto}
 *   cita       {texto, autor}
 *   cta        {titulo, texto, boton, url}   caja de llamada a la acción
 *   html       {html}             HTML libre (tablas, vídeos incrustados…)
 *
 * En los textos se admite: **negrita**, *cursiva* y [texto](https://enlace)
 */
declare(strict_types=1);

const TIPOS_BLOQUE = [
    'entradilla' => 'Entradilla',
    'parrafo'    => 'Párrafo',
    'h2'         => 'Título de sección',
    'h3'         => 'Subtítulo',
    'lista'      => 'Lista',
    'imagen'     => 'Imagen',
    'cita'       => 'Cita',
    'cta'        => 'Llamada a la acción',
    'html'       => 'HTML libre',
];

/** Lee articulos.contenido. Si no es JSON (contenido antiguo en HTML), lo envuelve en un bloque html. */
function bloques_desde_contenido(?string $contenido): array
{
    $contenido = (string) $contenido;
    if (trim($contenido) === '') {
        return [];
    }
    $datos = json_decode($contenido, true);
    if (is_array($datos) && array_is_list($datos)) {
        return normalizar_bloques($datos);
    }
    return [['tipo' => 'html', 'html' => $contenido]];
}

/** Limpia los bloques recibidos: solo tipos y claves conocidos, textos recortados, sin bloques vacíos. */
function normalizar_bloques(array $raw): array
{
    $out = [];
    foreach ($raw as $b) {
        $tipo = is_array($b) ? (string) ($b['tipo'] ?? '') : '';
        if (!isset(TIPOS_BLOQUE[$tipo])) {
            continue;
        }
        $s = static fn(string $k, int $max = 20000): string => mb_substr(trim(str_replace("\r\n", "\n", (string) ($b[$k] ?? ''))), 0, $max);

        switch ($tipo) {
            case 'entradilla':
            case 'parrafo':
                $n = ['texto' => $s('texto')];
                break;
            case 'h2':
            case 'h3':
                $n = ['texto' => $s('texto', 255)];
                break;
            case 'lista':
                $items = is_array($b['items'] ?? null) ? $b['items'] : preg_split('/\R/', (string) ($b['items'] ?? ''));
                $items = array_values(array_filter(
                    array_map(static fn($i) => mb_substr(trim((string) $i), 0, 2000), $items),
                    static fn($i) => $i !== ''
                ));
                $n = ['estilo' => ($b['estilo'] ?? '') === 'ol' ? 'ol' : 'ul', 'items' => $items];
                break;
            case 'imagen':
                $n = [
                    'src'        => $s('src', 500),
                    'alt'        => $s('alt', 300),
                    'decorativa' => !empty($b['decorativa']),
                    'pie'        => $s('pie', 500),
                    'ancho'      => max(0, (int) ($b['ancho'] ?? 0)),
                    'alto'       => max(0, (int) ($b['alto'] ?? 0)),
                ];
                break;
            case 'cita':
                $n = ['texto' => $s('texto', 5000), 'autor' => $s('autor', 200)];
                break;
            case 'cta':
                $n = ['titulo' => $s('titulo', 255), 'texto' => $s('texto', 2000), 'boton' => $s('boton', 100), 'url' => $s('url', 500)];
                break;
            case 'html':
                $n = ['html' => $s('html', 200000)];
                break;
        }

        // Descarta bloques sin ningún texto
        $relleno = array_filter(
            array_diff_key($n, ['estilo' => 1, 'decorativa' => 1, 'ancho' => 1, 'alto' => 1]),
            static fn($v) => is_array($v) ? $v !== [] : $v !== ''
        );
        if ($relleno) {
            $out[] = ['tipo' => $tipo] + $n;
        }
    }
    return $out;
}

/** Errores de los bloques, con el número de bloque para localizarlos. */
function validar_bloques(array $bloques): array
{
    $errores = [];
    foreach ($bloques as $i => $b) {
        $donde = 'Bloque ' . ($i + 1) . ' (' . TIPOS_BLOQUE[$b['tipo']] . ')';
        if ($b['tipo'] === 'imagen') {
            if ($b['src'] === '') {
                $errores[] = "$donde: falta la imagen.";
            } elseif (url_segura($b['src']) === '') {
                $errores[] = "$donde: la dirección de la imagen debe empezar por / o por https://.";
            }
            if (!$b['decorativa'] && $b['alt'] === '') {
                $errores[] = "$donde: escribe el texto alternativo o marca la imagen como decorativa.";
            }
        }
        if ($b['tipo'] === 'cta') {
            if ($b['titulo'] === '' || $b['boton'] === '' || $b['url'] === '') {
                $errores[] = "$donde: necesita título, texto del botón y enlace.";
            } elseif (url_segura($b['url']) === '') {
                $errores[] = "$donde: el enlace debe empezar por / o por https://.";
            }
        }
    }
    return $errores;
}

/** Valores de un artículo nuevo. */
function articulo_vacio(): array
{
    return [
        'titulo' => '', 'slug' => '', 'extracto' => '', 'contenido' => '[]', 'categoria_id' => null,
        'autor' => '', 'fecha' => date('Y-m-d H:i:s'), 'estado' => 'borrador', 'destacado' => 0,
        'imagen' => '', 'imagen_alt' => '', 'meta_titulo' => '', 'meta_descripcion' => '', 'og_imagen' => '',
        'tags' => '',
    ];
}

/**
 * Lee y valida el formulario del artículo.
 * Devuelve [articulo, bloques, errores por campo, errores de bloques].
 */
function articulo_desde_post(): array
{
    $bloquesRaw = json_decode((string) ($_POST['contenido'] ?? '[]'), true);
    $datos = $_POST;
    $datos['destacado'] = isset($_POST['destacado']) ? 1 : 0;
    return articulo_desde_datos($datos, is_array($bloquesRaw) && array_is_list($bloquesRaw) ? $bloquesRaw : []);
}

/**
 * Valida los datos de un artículo, vengan del formulario del panel o de la API.
 * $d: campos de texto (titulo, slug, extracto, categoria_id, autor, fecha, estado, destacado, imagen,
 * imagen_alt, meta_titulo, meta_descripcion, og_imagen, tags). $bloquesRaw: lista de bloques sin limpiar.
 * Devuelve [articulo, bloques, errores por campo, errores de bloques].
 */
function articulo_desde_datos(array $d, array $bloquesRaw): array
{
    $p = static fn(string $k): string => is_scalar($d[$k] ?? null) ? trim((string) $d[$k]) : '';

    $bloques = normalizar_bloques($bloquesRaw);

    $a = [
        'titulo'           => $p('titulo'),
        'slug'             => slugify($p('slug')),
        'extracto'         => $p('extracto'),
        'contenido'        => json_encode($bloques, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'categoria_id'     => (int) $p('categoria_id') ?: null,
        'autor'            => $p('autor'),
        'fecha'            => $p('fecha'),
        'estado'           => $p('estado') === 'publicado' ? 'publicado' : 'borrador',
        'destacado'        => !empty($d['destacado']) ? 1 : 0,
        'imagen'           => $p('imagen'),
        'imagen_alt'       => $p('imagen_alt'),
        'meta_titulo'      => $p('meta_titulo'),
        'meta_descripcion' => $p('meta_descripcion'),
        'og_imagen'        => $p('og_imagen'),
        'tags'             => $p('tags'),
    ];

    $err = [];
    if ($a['titulo'] === '') {
        $err['titulo'] = 'Escribe un título.';
    } elseif (mb_strlen($a['titulo']) > 255) {
        $err['titulo'] = 'El título no puede pasar de 255 caracteres.';
    }
    if (!$bloques) {
        $err['contenido'] = 'Añade al menos un bloque de contenido.';
    }
    if ($a['autor'] === '') {
        $err['autor'] = 'Indica el autor.';
    }

    $fecha = DateTime::createFromFormat('Y-m-d\TH:i', $a['fecha'])
        ?: DateTime::createFromFormat('Y-m-d\TH:i:s', $a['fecha'])
        ?: DateTime::createFromFormat('Y-m-d H:i:s', $a['fecha'])
        ?: DateTime::createFromFormat('!Y-m-d', $a['fecha']);
    // ISO 8601 con zona horaria (lo habitual en una API): se pasa a la hora de Madrid
    if (!$fecha && ($iso = DateTime::createFromFormat(DATE_ATOM, $a['fecha']) ?: DateTime::createFromFormat('Y-m-d\TH:i:s.vP', $a['fecha']))) {
        $fecha = $iso->setTimezone(new DateTimeZone('Europe/Madrid'));
    }
    if (!$fecha) {
        $err['fecha'] = 'Indica una fecha válida.';
    } else {
        $a['fecha'] = $fecha->format('Y-m-d H:i:s');
    }

    if ($a['imagen'] !== '' && url_segura($a['imagen']) === '') {
        $err['imagen'] = 'La dirección de la imagen debe empezar por / o por https://.';
    } elseif ($a['imagen'] !== '' && $a['imagen_alt'] === '') {
        $err['imagen_alt'] = 'Describe la imagen de portada (texto alternativo).';
    }
    if ($a['og_imagen'] !== '' && url_segura($a['og_imagen']) === '') {
        $err['og_imagen'] = 'La dirección debe empezar por / o por https://.';
    }
    if (mb_strlen($a['meta_descripcion']) > 300) {
        $err['meta_descripcion'] = 'La meta descripción no puede pasar de 300 caracteres.';
    }
    if ($a['categoria_id'] && !q_one('SELECT id FROM categorias WHERE id = ?', [$a['categoria_id']])) {
        $err['categoria_id'] = 'La categoría elegida ya no existe.';
    }

    return [$a, $bloques, $err, validar_bloques($bloques)];
}

/**
 * Guarda un artículo ya validado (crea si $id es 0) junto con sus tags. Devuelve el id.
 */
function guardar_articulo(int $id, array $articulo): int
{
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
    return $id;
}

// ── Tags ──────────────────────────────────────────────────────────────────
/** Convierte "accesibilidad, WCAG, ley" en una lista sin duplicados. */
function parse_tags(string $csv): array
{
    $out = [];
    foreach (explode(',', $csv) as $name) {
        $name = trim(preg_replace('/\s+/', ' ', $name));
        $slug = slugify($name);
        if ($name !== '' && $slug !== '' && !isset($out[$slug])) {
            $out[$slug] = mb_substr($name, 0, 60);
        }
    }
    return $out;
}

/** Sustituye los tags del artículo, creando los que no existan. */
function sync_tags(int $articuloId, string $csv): void
{
    q('DELETE FROM articulo_tag WHERE articulo_id = ?', [$articuloId]);
    foreach (parse_tags($csv) as $slug => $name) {
        q('INSERT INTO tags (nombre, slug) VALUES (?, ?) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)', [$name, $slug]);
        $tagId = (int) db()->insert_id;
        q('INSERT IGNORE INTO articulo_tag (articulo_id, tag_id) VALUES (?, ?)', [$articuloId, $tagId]);
    }
}
