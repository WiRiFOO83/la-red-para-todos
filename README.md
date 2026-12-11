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

## API para crear artículos
- `POST /api/articulos` con un JSON crea un artículo **como borrador** (no edita ni borra). Pensada para
  subir artículos escritos con una IA. Usa el mismo usuario y contraseña del panel.
- Formato completo y ejemplos: [`docs/api.md`](docs/api.md).

## Blog dinámico
- `/blog` (`blog/index.php`): artículos publicados, del más reciente al más antiguo, 10 por página,
  con filtro por categoría (`?categoria=`) y búsqueda (`?q=`).
- `/blog/{slug}` (`blog/articulo.php`, vía rewrite de nginx). Las URLs antiguas se redirigen (301)
  con la lista `REDIRECCIONES` de ese mismo fichero.
- Portada (`index.php`): el bloque «Último artículo» sale de la base de datos; el resto es estático.
- Solo se muestran los artículos en estado «publicado» con fecha ya alcanzada: una fecha futura los programa.
- Plantilla común (cabecera, pie, metadatos, tarjetas): `includes/publico.php`.
