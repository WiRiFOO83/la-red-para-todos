# La red para todos

Web accesible de "La red para todos": páginas estáticas más un blog dinámico (PHP + MySQL).

## Desarrollo local

La portada y el blog son PHP y necesitan nginx y MySQL, así que `node server.js` ya solo sirve
las páginas estáticas. Para probarlo todo, construye la imagen Docker:

```powershell
docker build -t red-para-todos .
docker run -p 8080:80 -e DB_HOST=... -e DB_USER=... -e DB_PASS=... -e DB_NAME=red_para_todos red-para-todos
```

Después abre `http://127.0.0.1:8080`.

## Despliegue en producción (Coolify + Hetzner)

### Requisitos previos
- Repositorio GitHub: `WiRiFOO83/la-red-para-todos`
- Subdominio DNS apuntando al servidor: `redparatodos.sga-itec.com → IP Hetzner`

### Pasos en Coolify
1. **New Resource → Application → GitHub**
2. Selecciona el repo `WiRiFOO83/la-red-para-todos`, rama `main`
3. **Build Pack → Dockerfile**
4. **Port → 80**
5. **Domain → `redparatodos.sga-itec.com`** (Coolify gestiona el SSL automáticamente)
6. Deploy

### Variables de entorno (Coolify → Environment Variables)
| Variable | Uso |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME` | Conexión MySQL del panel `/admin` |
| `ADMIN_USER`, `ADMIN_PASS` | Acceso al panel y a la API (por defecto `admin` / `1234`: cámbialo; con `1234` la API no funciona) |
| `SITE_URL` | Opcional. Dirección pública para enlaces absolutos (por defecto `https://redparatodos.sga-itec.com`) |

Las credenciales **no** se suben al repositorio (es público). Para tenerlas a mano en local, copia
`admin/includes/config.local.example.php` como `admin/includes/config.local.php` (ignorado por git).

## Panel de administración (`/admin`)
- PHP 8.3 + mysqli, servido por PHP-FPM detrás de nginx en el mismo contenedor.
- CRUD de artículos, categorías y tags (los tags se escriben a mano, separados por comas).
- Esquema de la base de datos: [`sql/schema.sql`](sql/schema.sql). Ejecútalo una vez en el MySQL de Coolify.
  Si ya tenías la primera versión, ejecuta solo [`sql/001-campos-visuales.sql`](sql/001-campos-visuales.sql).
- El contenido de cada artículo se guarda como bloques (JSON) y se convierte en HTML con
  `admin/includes/render.php`, usando las mismas clases que los artículos estáticos. Las piezas nuevas
  (imágenes en el cuerpo, citas, listas con viñetas) se estilan en `blog.css`.
- Las imágenes subidas se guardan en MySQL (tabla `medios`) y se sirven en `/media/{id}-{nombre}`:
  así no se pierden al redesplegar el contenedor.

## API para crear artículos (para IAs)

`POST /api/articulos` crea un artículo nuevo en el blog a partir de un JSON. Está pensada para que una IA
(Claude Code, ChatGPT con acciones, n8n…) suba artículos ya escritos. Puedes pegarle esta sección como instrucciones.

- **Solo crea** artículos: no edita ni borra.
- **Todo entra como borrador.** Una persona lo revisa y lo publica desde el panel (`/admin`).
- Autenticación con el **usuario y la contraseña del panel** (`ADMIN_USER` / `ADMIN_PASS`). Con la contraseña por
  defecto (`1234`) la API está desactivada.
- Código: [`api/articulos.php`](api/articulos.php). Usa la misma validación y el mismo guardado que el editor
  del panel ([`admin/includes/articulos.php`](admin/includes/articulos.php)).

### Instrucciones para la IA

1. Escribe el artículo como una lista de **bloques** (ver tipos más abajo), en español, con frases claras.
2. Las credenciales están en `.api.local`, en la raíz del repositorio (ignorado por git):
   `{ "usuario": "…", "password": "…" }`. Léelo con un script y no muestres nunca la contraseña en
   mensajes, comandos ni logs. Si no existe, pide a la persona que lo cree; no le pidas la contraseña por el chat.
3. **Antes de enviar**, enseña el artículo a la persona y pide confirmación.
4. Envía el JSON por la entrada estándar para que la contraseña no aparezca en la línea de comandos:

   ```sh
   node -e "const c=JSON.parse(require('fs').readFileSync('.api.local','utf8'));
     const a=JSON.parse(require('fs').readFileSync('articulo.json','utf8'));
     process.stdout.write(JSON.stringify({...c,...a}))" \
   | curl -s -X POST https://redparatodos.sga-itec.com/api/articulos \
       -H "Content-Type: application/json" --data-binary @-
   ```

5. Si la respuesta es **422**, corrige lo que indica `errores` y vuelve a enviar (no se ha creado nada).
   Si es **201**, da a la persona el enlace `url_editar` para revisarlo y publicarlo.
6. No reenvíes un artículo que ya devolvió 201: se crearía un duplicado (con slug `-2`).
7. Imagen por defecto si no hay otra: `/assets/blog.webp` (1376 × 768).

### Petición

```
POST https://redparatodos.sga-itec.com/api/articulos
Content-Type: application/json
```

#### Ejemplo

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

#### Campos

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

#### Tipos de bloque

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

### Respuestas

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

### Ejemplo con curl

```sh
curl -X POST https://redparatodos.sga-itec.com/api/articulos \
  -H "Content-Type: application/json" \
  --data @articulo.json
```

## Blog dinámico
- `/blog` (`blog/index.php`): artículos publicados, del más reciente al más antiguo, 10 por página,
  con filtro por categoría (`?categoria=`) y búsqueda (`?q=`).
- `/blog/{slug}` (`blog/articulo.php`, vía rewrite de nginx). Las URLs antiguas se redirigen (301)
  con la lista `REDIRECCIONES` de ese mismo fichero.
- Portada (`index.php`): el bloque «Último artículo» sale de la base de datos; el resto es estático.
- Solo se muestran los artículos en estado «publicado» con fecha ya alcanzada: una fecha futura los programa.
- Plantilla común (cabecera, pie, metadatos, tarjetas): `includes/publico.php`.
