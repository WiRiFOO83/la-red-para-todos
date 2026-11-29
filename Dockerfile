# ─────────────────────────────────────────────
#  La red para todos · Imagen de producción
#  Fase actual: sitio estático (HTML / CSS / JS)
# ─────────────────────────────────────────────
#
#  Para añadir PHP en el futuro cambia la base por:
#    FROM php:8.3-fpm-alpine
#  y añade en nginx.conf el bloque fastcgi_pass.
#  Para MySQL añade un servicio en Coolify (MariaDB / MySQL).
# ─────────────────────────────────────────────

FROM nginx:stable-alpine

# Elimina la página de bienvenida por defecto
RUN rm -f /etc/nginx/conf.d/default.conf

# Instala nuestra configuración de nginx
COPY nginx.conf /etc/nginx/conf.d/default.conf

# Copia el sitio estático
COPY . /usr/share/nginx/html/

EXPOSE 80

CMD ["nginx", "-g", "daemon off;"]
