-- ─────────────────────────────────────────────
--  Migración 001 · Solo si ya ejecutaste la primera versión de schema.sql
--  Añade portada, destacado, SEO y la tabla de imágenes subidas.
-- ─────────────────────────────────────────────
USE red_para_todos;

ALTER TABLE articulos
  ADD COLUMN imagen           VARCHAR(500) NULL AFTER contenido,
  ADD COLUMN imagen_alt       VARCHAR(255) NULL AFTER imagen,
  ADD COLUMN destacado        TINYINT(1)   NOT NULL DEFAULT 0 AFTER estado,
  ADD COLUMN meta_titulo      VARCHAR(255) NULL AFTER destacado,
  ADD COLUMN meta_descripcion VARCHAR(300) NULL AFTER meta_titulo,
  ADD COLUMN og_imagen        VARCHAR(500) NULL AFTER meta_descripcion;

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
