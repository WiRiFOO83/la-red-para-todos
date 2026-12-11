# API para crear artículos

Crea artículos nuevos en el blog de **La red para todos** enviando un JSON. Pensada para subir
artículos escritos con ayuda de una IA: puedes pegarle este documento como instrucciones.

- **Solo crea** artículos: no edita ni borra.
- **Todo entra como borrador.** Se revisa y se publica desde el panel (`/admin`).
- Autenticación con el **usuario y la contraseña del panel**.

## Petición

```
POST https://redparatodos.sga-itec.com/api/articulos
Content-Type: application/json
```

### Ejemplo

```json
{
  "usuario": "…",
  "password": "…",
  "titulo": "Qué es el contraste de color y por qué importa",
  "extracto": "Resumen de 1-2 frases para la tarjeta del blog y para buscadores.",
  "categoria": "normativa",
  "tags": ["contraste", "WCAG"],
  "fecha": "2026-12-15T09:00",
  "meta_titulo": "Contraste de color accesible: guía rápida",
  "meta_descripcion": "Qué ratio de contraste pide WCAG 2.2 y cómo comprobarlo en tu web.",
  "bloques": [
    { "tipo": "entradilla", "texto": "Párrafo de apertura, en letra grande." },
    { "tipo": "h2", "texto": "Por qué importa" },
    { "tipo": "parrafo", "texto": "Texto con **negrita**, *cursiva* y un [enlace](https://www.w3.org/WAI/).\n\nUna línea en blanco separa párrafos." },
    { "tipo": "h3", "texto": "Un subapartado" },
    { "tipo": "lista", "estilo": "ul", "items": ["Primer punto", "Segundo punto"] },
    { "tipo": "cita", "texto": "La accesibilidad no es una función extra.", "autor": "Nombre de la persona" },
    { "tipo": "imagen", "src": "https://…/imagen.webp", "alt": "Descripción de lo que muestra la imagen", "pie": "Pie opcional" },
    { "tipo": "cta", "titulo": "¿Tu web tiene puntos ciegos?", "texto": "Compruébalo en 5 minutos.", "boton": "Hacer el test", "url": "/test-puntos-ciegos" }
  ]
}
```

En vez de `usuario` y `password` en el JSON también vale la cabecera `Authorization: Basic …`.

### Campos

| Campo | Obligatorio | Descripción |
|---|---|---|
| `titulo` | Sí | Máximo 255 caracteres. |
| `bloques` | Sí | Lista de bloques (ver abajo). Al menos uno con contenido. |
| `extracto` | No | Resumen para la tarjeta del listado. Si no hay `meta_descripcion`, se usa también para buscadores. |
| `categoria` | No | Slug, nombre o id de una categoría **existente**. Si no existe, la respuesta trae la lista de las válidas. |
| `tags` | No | Lista de textos (`["WCAG", "contraste"]`) o texto separado por comas. Los que no existan se crean. |
| `autor` | No | Por defecto, el autor del último artículo. |
| `fecha` | No | `2026-12-15T09:00`, `2026-12-15 09:00:00`, `2026-12-15` o ISO 8601 con zona (`2026-12-15T09:00:00+01:00`). Hora de Madrid. Por defecto, ahora. |
| `slug` | No | Por defecto se genera desde el título. Si ya existe, se añade `-2`, `-3`… |
| `destacado` | No | `true` / `false`. |
| `imagen`, `imagen_alt` | No | Imagen de portada (URL que empiece por `/` o `https://`) y su texto alternativo (obligatorio si hay imagen). |
| `meta_titulo`, `meta_descripcion` | No | Para buscadores. La descripción, máximo 300 caracteres. |
| `og_imagen` | No | Imagen para redes sociales (`/…` o `https://…`). |
| `estado` | — | Se ignora: siempre se crea como borrador. |

### Tipos de bloque

| `tipo` | Campos | Uso |
|---|---|---|
| `entradilla` | `texto` | Párrafo de apertura en tamaño grande. Normalmente el primero. |
| `parrafo` | `texto` | Uno o varios párrafos, separados por una línea en blanco (`\n\n`). |
| `h2` | `texto` | Título de sección (abre una sección con línea superior). |
| `h3` | `texto` | Subtítulo dentro de una sección. |
| `lista` | `estilo` (`ul` o `ol`), `items` (lista de textos) | Lista con viñetas o numerada. |
| `imagen` | `src`, `alt`, `decorativa` (bool), `pie`, `ancho`, `alto` | `src` empieza por `/` o `https://`. `alt` es obligatorio salvo con `"decorativa": true`. |
| `cita` | `texto`, `autor` | Cita destacada. |
| `cta` | `titulo`, `texto`, `boton`, `url` | Caja de llamada a la acción. `titulo`, `boton` y `url` obligatorios. |
| `html` | `html` | HTML libre (tablas, vídeos incrustados…). Úsalo solo si no hay otro bloque que sirva. |

En los textos se admite `**negrita**`, `*cursiva*` y `[texto](https://enlace)`. No uses HTML fuera del bloque `html`.

Pautas de estilo: un solo `h1` lo pone el título, así que dentro del artículo empieza por `h2` y no te saltes
niveles (`h3` solo dentro de un `h2`). Los enlaces deben tener un texto que se entienda fuera de contexto
(nada de «pincha aquí»).

## Respuestas

**201 — creado**

```json
{
  "ok": true,
  "id": 7,
  "titulo": "Qué es el contraste de color y por qué importa",
  "slug": "que-es-el-contraste-de-color-y-por-que-importa",
  "estado": "borrador",
  "url_editar": "https://redparatodos.sga-itec.com/admin/articulo.php?id=7",
  "url_publica": "https://redparatodos.sga-itec.com/blog/que-es-el-contraste-de-color-y-por-que-importa",
  "mensaje": "Artículo creado como borrador. …",
  "avisos": []
}
```

**422 — datos incorrectos**: no se crea nada; corrige y vuelve a enviar.

```json
{
  "ok": false,
  "error": "No se ha creado el artículo. Corrige estos errores y vuelve a enviarlo.",
  "errores": ["Bloque 3 (Imagen): escribe el texto alternativo o marca la imagen como decorativa."]
}
```

Otros: `400` JSON no válido · `401` usuario o contraseña incorrectos · `405` método distinto de POST ·
`503` API desactivada (contraseña por defecto) o base de datos no disponible.

## Ejemplo con curl

```sh
curl -X POST https://redparatodos.sga-itec.com/api/articulos \
  -H "Content-Type: application/json" \
  --data @articulo.json
```

Para no escribir la contraseña en el JSON del artículo, guárdala en `.api.local` en la raíz del
repositorio (ignorado por git), con este formato:

```json
{ "usuario": "…", "password": "…" }
```
