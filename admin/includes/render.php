<?php
/*
 * Convierte un artículo (bloques JSON) en el mismo HTML que usa el artículo estático
 * /blog/web-perdiendo-clientes-incumpliendo-ley-accesibilidad/: mismas clases de styles.css.
 * Las piezas que no existían en la web estática (imagen en el cuerpo, cita, lista con viñetas)
 * se estilan en /blog.css.
 *
 * Requiere core.php (e(), url_segura()).
 */
declare(strict_types=1);

const ART_P    = 'text-[1.0625rem] leading-[1.8] md:text-lg';
const ART_LEAD = 'text-lg md:text-xl md:leading-[1.75]';
const ART_STRONG = 'font-semibold text-heading';
const ART_BTN  = 'inline-flex items-center justify-center gap-2 rounded-full font-medium cursor-pointer transition-colors disabled:pointer-events-none disabled:opacity-50 disabled:cursor-not-allowed [&amp;_svg]:pointer-events-none [&amp;_svg]:size-4 [&amp;_svg]:shrink-0 bg-primary text-primary-foreground shadow-sm hover:bg-primary-hover min-h-12 px-6 text-base mt-10 h-auto whitespace-normal py-4 text-center leading-snug';
const ICON_ARROW_RIGHT = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>';
const ICON_ARROW_LEFT = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-4 w-4" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>';

/** Formato en línea: escapa el HTML y convierte **negrita**, *cursiva* y [texto](url). */
function art_inline(string $texto): string
{
    $t = e($texto);
    $t = preg_replace_callback('/\[([^\]\n]+)\]\(([^)\s]+)\)/u', static function (array $m): string {
        $url = url_segura(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'));
        if ($url === '') {
            return $m[0];
        }
        $externo = preg_match('#^https?://#i', $url) === 1;
        return '<a class="link-inline" href="' . e($url) . '"'
            . ($externo ? ' rel="noopener"' : '') . '>' . $m[1] . '</a>';
    }, $t);
    $t = preg_replace('/\*\*(.+?)\*\*/su', '<strong class="' . ART_STRONG . '">$1</strong>', $t);
    $t = preg_replace('/(?<![*\w])\*(?![\s*])(.+?)(?<![\s*])\*(?![*\w])/su', '<em>$1</em>', $t);
    return nl2br($t, false);
}

/** Uno o varios párrafos: una línea en blanco separa párrafos. */
function art_parrafos(string $texto, string $clase): string
{
    $html = '';
    foreach (preg_split('/\n\s*\n/', trim($texto)) as $p) {
        if (trim($p) !== '') {
            $html .= '<p class="' . trim($clase) . '">' . art_inline(trim($p)) . '</p>';
        }
    }
    return $html;
}

/** Un bloque de contenido. $mt: clase de margen superior según dónde cae. */
function art_bloque(array $b, string $mt, int $n): string
{
    $sp = $mt !== '' ? $mt . ' ' : '';
    switch ($b['tipo']) {
        case 'entradilla':
            return art_parrafos($b['texto'], $sp . ART_LEAD);
        case 'parrafo':
            return art_parrafos($b['texto'], $sp . ART_P);
        case 'lista':
            $li = '';
            foreach ($b['items'] as $item) {
                $li .= '<li class="' . ART_P . '">' . art_inline($item) . '</li>';
            }
            return $b['estilo'] === 'ol'
                ? '<ol class="' . $sp . 'list-decimal space-y-4 pl-6 marker:font-semibold marker:text-heading">' . $li . '</ol>'
                : '<ul class="' . $sp . 'art-lista space-y-4 pl-6">' . $li . '</ul>';
        case 'imagen':
            $src = url_segura($b['src']);
            if ($src === '') {
                return '';
            }
            $dims = ($b['ancho'] && $b['alto']) ? ' width="' . $b['ancho'] . '" height="' . $b['alto'] . '"' : '';
            return '<figure class="' . $sp . 'art-figura">'
                . '<img src="' . e($src) . '" alt="' . ($b['decorativa'] ? '' : e($b['alt'])) . '"' . $dims . ' loading="lazy" decoding="async">'
                . ($b['pie'] !== '' ? '<figcaption>' . art_inline($b['pie']) . '</figcaption>' : '')
                . '</figure>';
        case 'cita':
            return '<figure class="' . $sp . 'art-cita"><blockquote>' . art_parrafos($b['texto'], '') . '</blockquote>'
                . ($b['autor'] !== '' ? '<figcaption>— ' . art_inline($b['autor']) . '</figcaption>' : '')
                . '</figure>';
        case 'html':
            return '<div class="' . $sp . 'art-html">' . $b['html'] . '</div>';
    }
    return '';
}

/** Caja de llamada a la acción (igual que la del artículo estático). */
function art_cta(array $b, string $mt, int $n): string
{
    $id = 'cta-title-' . $n;
    $url = url_segura($b['url']) ?: '/';
    return '<section aria-labelledby="' . $id . '" class="relative mx-auto ' . $mt . ' max-w-4xl overflow-hidden rounded-[2rem] border border-border-strong bg-card p-8 shadow-soft md:p-14">'
        . '<div aria-hidden="true" class="absolute inset-x-0 top-0 h-1.5 bg-primary"></div>'
        . '<div class="mx-auto max-w-3xl text-center">'
        . '<h2 id="' . $id . '" class="text-2xl md:text-[2.2rem]">' . art_inline($b['titulo']) . '</h2>'
        . ($b['texto'] !== '' ? art_parrafos($b['texto'], ART_P . ' mt-6') : '')
        . '<a class="' . ART_BTN . '" href="' . e($url) . '">' . e($b['boton']) . ' ' . ICON_ARROW_RIGHT . '</a>'
        . '</div></section>';
}

/**
 * Cuerpo del artículo. Agrupa los bloques como la web estática:
 * lo anterior al primer H2 va en la introducción; cada H2 abre una <section> con línea superior;
 * cada H3 agrupa lo que le sigue en un <div class="mt-10">.
 */
function render_bloques(array $bloques): string
{
    $html = '';
    $abierto = null;   // null | 'intro' | 'seccion'
    $enH3 = false;
    $hayAntes = false; // ya se ha pintado algo antes

    $cerrar = static function () use (&$html, &$abierto, &$enH3): void {
        if ($enH3) {
            $html .= '</div>';
            $enH3 = false;
        }
        if ($abierto !== null) {
            $html .= $abierto === 'intro' ? '</div>' : '</section>';
            $abierto = null;
        }
    };

    foreach ($bloques as $i => $b) {
        $tipo = $b['tipo'];

        if ($tipo === 'h2') {
            $cerrar();
            $clase = $hayAntes ? 'mx-auto max-w-3xl mt-16 border-t border-border pt-14 md:mt-20 md:pt-16' : 'mx-auto max-w-3xl';
            $html .= '<section class="' . $clase . '"><h2 class="text-2xl md:text-[2.1rem]">' . art_inline($b['texto']) . '</h2>';
            $abierto = 'seccion';
            $hayAntes = true;
            continue;
        }

        if ($tipo === 'cta') {
            $cerrar();
            $html .= art_cta($b, $hayAntes ? 'mt-16 md:mt-24' : '', $i + 1);
            $hayAntes = true;
            continue;
        }

        if ($abierto === null) {
            $html .= '<div class="mx-auto max-w-3xl space-y-6' . ($hayAntes ? ' mt-16 md:mt-20' : '') . '">';
            $abierto = 'intro';
        }

        if ($tipo === 'h3') {
            if ($abierto === 'seccion') {
                if ($enH3) {
                    $html .= '</div>';
                }
                $html .= '<div class="mt-10">';
                $enH3 = true;
            }
            $html .= '<h3 class="text-xl md:text-2xl">' . art_inline($b['texto']) . '</h3>';
            $hayAntes = true;
            continue;
        }

        // En la introducción el espaciado lo pone space-y-6
        $mt = $abierto === 'intro' ? '' : ($enH3 ? 'mt-4' : 'mt-6');
        $html .= art_bloque($b, $mt, $i + 1);
        $hayAntes = true;
    }
    $cerrar();

    return $html;
}

/** <article> completo, igual que la página estática del artículo. */
function render_articulo(array $a, ?string $categoria, array $bloques): string
{
    $html = '<div class="border-b border-border bg-card"><article class="container-page py-16 md:py-24">'
        . '<a class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-heading hover:text-accent-foreground" href="/blog">' . ICON_ARROW_LEFT . ' Volver al blog</a>'
        . '<header class="mx-auto mt-8 max-w-3xl">'
        . ($categoria ? '<p class="font-mono text-xs uppercase tracking-[0.14em] text-ocre">' . e($categoria) . '</p>' : '')
        . '<h1 class="mt-4 text-3xl leading-[1.1] md:text-5xl">' . e($a['titulo']) . '</h1>'
        . '</header>';

    $img = url_segura((string) ($a['imagen'] ?? ''));
    if ($img !== '') {
        $html .= '<figure class="rounded-3xl border border-border bg-secondary p-3 shadow-soft mx-auto mt-12 aspect-[16/9] max-w-4xl">'
            . '<img src="' . e($img) . '" alt="' . e($a['imagen_alt'] ?? '') . '" class="h-full w-full rounded-2xl object-cover"/>'
            . '</figure>';
    }

    $html .= '<div class="mt-14 md:mt-20">' . render_bloques($bloques) . '</div>';
    return $html . '</article></div>';
}
