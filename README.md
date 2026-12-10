# La red para todos

Replica estática y accesible de la web de "La red para todos".

## Desarrollo local

Inicia el servidor local incluido:

```powershell
node server.js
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
| `ADMIN_USER`, `ADMIN_PASS` | Acceso al panel (por defecto `admin` / `1234`: cámbialo) |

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

