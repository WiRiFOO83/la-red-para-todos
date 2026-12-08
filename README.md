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

### Futuras ampliaciones
- **PHP**: cambia la imagen base en `Dockerfile` a `php:8.3-fpm-alpine` y actualiza `nginx.conf` con el bloque `fastcgi_pass`
- **MySQL/MariaDB**: añade un servicio de base de datos en Coolify y enlázalo al contenedor principal

