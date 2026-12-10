-- ─────────────────────────────────────────────
--  La red para todos · Esquema de la base de datos
--  MySQL 8 / MariaDB 10.5+
--  (Si ya ejecutaste la versión anterior, usa 001-campos-visuales.sql)
-- ─────────────────────────────────────────────

CREATE DATABASE IF NOT EXISTS red_para_todos
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE red_para_todos;

-- Categorías: cada artículo pertenece a una (o a ninguna)
CREATE TABLE IF NOT EXISTS categorias (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre      VARCHAR(100) NOT NULL,
  slug        VARCHAR(120) NOT NULL,
  descripcion VARCHAR(255) NULL,
  creado_en   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categorias_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Imágenes subidas desde el panel. Se guardan en la base de datos para que
-- no se pierdan al redesplegar el contenedor. Se sirven en /media/{id}-{nombre}
CREATE TABLE IF NOT EXISTS medios (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre    VARCHAR(120) NOT NULL,
  mime      VARCHAR(50)  NOT NULL,
  ancho     INT UNSIGNED NULL,
  alto      INT UNSIGNED NULL,
  tamano    INT UNSIGNED NOT NULL,
  datos     MEDIUMBLOB   NOT NULL,
  creado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Artículos
--   contenido: lista de bloques en JSON (párrafos, títulos, imágenes, listas, citas…)
--   imagen / imagen_alt: portada (cabecera del artículo y tarjeta del listado)
--   destacado: etiqueta «Artículo destacado» en el listado
--   meta_titulo / meta_descripcion / og_imagen: buscadores y redes (opcionales)
CREATE TABLE IF NOT EXISTS articulos (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo           VARCHAR(255) NOT NULL,
  slug             VARCHAR(255) NOT NULL,
  extracto         TEXT         NULL,
  contenido        MEDIUMTEXT   NOT NULL,
  imagen           VARCHAR(500) NULL,
  imagen_alt       VARCHAR(255) NULL,
  categoria_id     INT UNSIGNED NULL,
  autor            VARCHAR(100) NOT NULL,
  fecha            DATETIME     NOT NULL,
  estado           ENUM('borrador','publicado') NOT NULL DEFAULT 'borrador',
  destacado        TINYINT(1)   NOT NULL DEFAULT 0,
  meta_titulo      VARCHAR(255) NULL,
  meta_descripcion VARCHAR(300) NULL,
  og_imagen        VARCHAR(500) NULL,
  creado_en        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_articulos_slug (slug),
  KEY idx_articulos_categoria (categoria_id),
  KEY idx_articulos_estado_fecha (estado, fecha),
  CONSTRAINT fk_articulos_categoria
    FOREIGN KEY (categoria_id) REFERENCES categorias (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tags (se crean a mano desde el formulario del artículo o desde /admin/tags.php)
CREATE TABLE IF NOT EXISTS tags (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(60)  NOT NULL,
  slug   VARCHAR(80)  NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tags_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Relación N:M artículos ↔ tags
CREATE TABLE IF NOT EXISTS articulo_tag (
  articulo_id INT UNSIGNED NOT NULL,
  tag_id      INT UNSIGNED NOT NULL,
  PRIMARY KEY (articulo_id, tag_id),
  KEY idx_articulo_tag_tag (tag_id),
  CONSTRAINT fk_articulo_tag_articulo
    FOREIGN KEY (articulo_id) REFERENCES articulos (id) ON DELETE CASCADE,
  CONSTRAINT fk_articulo_tag_tag
    FOREIGN KEY (tag_id) REFERENCES tags (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Datos iniciales: la categoría que ya usa el blog
INSERT IGNORE INTO categorias (nombre, slug, descripcion)
VALUES ('Normativa', 'normativa', 'Leyes, reales decretos y estándares de accesibilidad');
