# ─────────────────────────────────────────────
#  La red para todos · Imagen de producción
#  nginx (sitio estático) + PHP-FPM (panel /admin con MySQL)
# ─────────────────────────────────────────────
#
#  Variables de entorno necesarias (Coolify → Environment Variables):
#    DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME
#    ADMIN_USER, ADMIN_PASS   (acceso al panel y a la API /api/articulos; por defecto admin / 1234)
# ─────────────────────────────────────────────

FROM php:8.3-fpm-alpine

# nginx + extensión mysqli.
# clear_env = no: PHP-FPM ve las variables de entorno del contenedor (DB_*, ADMIN_*).
# expose_php = Off: no anuncia la versión de PHP. Límites de subida para las imágenes (máx. 5 MB).
RUN apk add --no-cache nginx \
 && docker-php-ext-install mysqli \
 && rm -f /etc/nginx/http.d/default.conf \
 && printf '[www]\nclear_env = no\n' > /usr/local/etc/php-fpm.d/zz-env.conf \
 && printf 'expose_php = Off\nupload_max_filesize = 8M\npost_max_size = 12M\n' > /usr/local/etc/php/conf.d/zz-custom.ini

# Configuración de nginx
COPY nginx.conf /etc/nginx/http.d/default.conf

# Copia el sitio
COPY . /usr/share/nginx/html/

EXPOSE 80

# PHP-FPM en segundo plano y nginx en primer plano
CMD ["sh", "-c", "php-fpm -D && exec nginx -g 'daemon off;'"]
