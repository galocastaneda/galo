-- =====================================================================
--  Nör Detailing - Estructura de base de datos
--  Compatible con MySQL 5.7+ / MariaDB 10.2+ (XAMPP)
--  Importar desde phpMyAdmin: pestaña "Importar" > seleccionar este archivo.
--  El script crea la base "nordetailing" si no existe.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '-03:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `nordetailing`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `nordetailing`;

DROP TABLE IF EXISTS `login_intentos`;
DROP TABLE IF EXISTS `consultas`;
DROP TABLE IF EXISTS `trabajo_fotos`;
DROP TABLE IF EXISTS `trabajos`;
DROP TABLE IF EXISTS `turnos`;
DROP TABLE IF EXISTS `fechas_bloqueadas`;
DROP TABLE IF EXISTS `horarios_disponibles`;
DROP TABLE IF EXISTS `paquete_servicios`;
DROP TABLE IF EXISTS `paquetes`;
DROP TABLE IF EXISTS `servicios`;
DROP TABLE IF EXISTS `vehiculos`;
DROP TABLE IF EXISTS `clientes`;
DROP TABLE IF EXISTS `administradores`;
DROP TABLE IF EXISTS `configuracion`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Administradores del panel
-- ---------------------------------------------------------------------
CREATE TABLE `administradores` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario`        VARCHAR(50)  NOT NULL,
  `nombre`         VARCHAR(100) NOT NULL,
  `password_hash`  VARCHAR(255) NOT NULL,
  `activo`         TINYINT(1)   NOT NULL DEFAULT 1,
  `ultimo_acceso`  DATETIME     NULL DEFAULT NULL,
  `creado_en`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_usuario` (`usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Clientes (se crean automáticamente al solicitar un turno)
-- ---------------------------------------------------------------------
CREATE TABLE `clientes` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(120) NOT NULL,
  `telefono`    VARCHAR(30)  NOT NULL COMMENT 'Solo dígitos, normalizado',
  `email`       VARCHAR(150) NULL DEFAULT NULL,
  `notas`       TEXT         NULL,
  `creado_en`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en` DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cliente_telefono` (`telefono`),
  KEY `idx_cliente_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Vehículos de cada cliente
-- ---------------------------------------------------------------------
CREATE TABLE `vehiculos` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cliente_id`  INT UNSIGNED NOT NULL,
  `marca`       VARCHAR(60)  NOT NULL,
  `modelo`      VARCHAR(80)  NOT NULL,
  `anio`        SMALLINT UNSIGNED NULL DEFAULT NULL,
  `patente`     VARCHAR(15)  NULL DEFAULT NULL,
  `color`       VARCHAR(40)  NULL DEFAULT NULL,
  `creado_en`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vehiculo_cliente` (`cliente_id`),
  CONSTRAINT `fk_vehiculo_cliente` FOREIGN KEY (`cliente_id`)
    REFERENCES `clientes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Servicios
-- ---------------------------------------------------------------------
CREATE TABLE `servicios` (
  `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`             VARCHAR(100) NOT NULL,
  `slug`               VARCHAR(120) NOT NULL,
  `descripcion_corta`  VARCHAR(255) NOT NULL DEFAULT '',
  `descripcion`        TEXT         NULL,
  `precio`             DECIMAL(12,2) NULL DEFAULT NULL COMMENT 'NULL = a consultar',
  `precio_desde`       TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = mostrar "desde $X"',
  `imagen`             VARCHAR(255) NULL DEFAULT NULL,
  `icono`              VARCHAR(30)  NOT NULL DEFAULT 'interior',
  `orden`              INT          NOT NULL DEFAULT 0,
  `activo`             TINYINT(1)   NOT NULL DEFAULT 1,
  `creado_en`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_servicio_slug` (`slug`),
  KEY `idx_servicio_activo_orden` (`activo`, `orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Paquetes
-- ---------------------------------------------------------------------
CREATE TABLE `paquetes` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`          VARCHAR(80)  NOT NULL,
  `slug`            VARCHAR(100) NOT NULL,
  `descripcion`     TEXT         NULL,
  `items_extra`     TEXT         NULL COMMENT 'Ítems adicionales, uno por línea',
  `precio`          DECIMAL(12,2) NULL DEFAULT NULL COMMENT 'NULL = a consultar',
  `precio_desde`    TINYINT(1)   NOT NULL DEFAULT 0,
  `destacado`       TINYINT(1)   NOT NULL DEFAULT 0,
  `orden`           INT          NOT NULL DEFAULT 0,
  `activo`          TINYINT(1)   NOT NULL DEFAULT 1,
  `creado_en`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_paquete_slug` (`slug`),
  KEY `idx_paquete_activo_orden` (`activo`, `orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Servicios incluidos en cada paquete (N a N)
-- ---------------------------------------------------------------------
CREATE TABLE `paquete_servicios` (
  `paquete_id`   INT UNSIGNED NOT NULL,
  `servicio_id`  INT UNSIGNED NOT NULL,
  `orden`        INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`paquete_id`, `servicio_id`),
  KEY `idx_ps_servicio` (`servicio_id`),
  CONSTRAINT `fk_ps_paquete` FOREIGN KEY (`paquete_id`)
    REFERENCES `paquetes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ps_servicio` FOREIGN KEY (`servicio_id`)
    REFERENCES `servicios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Disponibilidad: horarios por día de la semana
-- dia_semana: 0 = domingo, 1 = lunes ... 6 = sábado (igual que PHP date('w'))
-- ---------------------------------------------------------------------
CREATE TABLE `horarios_disponibles` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dia_semana`  TINYINT UNSIGNED NOT NULL,
  `hora`        TIME NOT NULL,
  `activo`      TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_horario_dia_hora` (`dia_semana`, `hora`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Fechas sin atención (feriados, vacaciones, etc.)
-- ---------------------------------------------------------------------
CREATE TABLE `fechas_bloqueadas` (
  `id`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fecha`   DATE NOT NULL,
  `motivo`  VARCHAR(150) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fecha_bloqueada` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Turnos / reservas
-- La columna generada `bloqueo_horario` vale 1 solo para turnos
-- confirmados o completados: el índice único impide dos turnos
-- confirmados en la misma fecha y hora (los NULL no colisionan).
-- ---------------------------------------------------------------------
CREATE TABLE `turnos` (
  `id`                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cliente_id`             INT UNSIGNED NOT NULL,
  `vehiculo_id`            INT UNSIGNED NULL DEFAULT NULL,
  `servicio_id`            INT UNSIGNED NULL DEFAULT NULL,
  `paquete_id`             INT UNSIGNED NULL DEFAULT NULL,
  `fecha`                  DATE NOT NULL,
  `hora`                   TIME NOT NULL,
  `retiro_domicilio`       TINYINT(1) NOT NULL DEFAULT 0,
  `comentarios`            TEXT NULL,
  `estado`                 ENUM('pendiente','confirmado','rechazado','cancelado','completado') NOT NULL DEFAULT 'pendiente',
  `observaciones_internas` TEXT NULL,
  `ip_origen`              VARCHAR(45) NULL DEFAULT NULL,
  `bloqueo_horario`        TINYINT(1) GENERATED ALWAYS AS (IF(`estado` IN ('confirmado','completado'), 1, NULL)) STORED,
  `creado_en`              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_turno_horario_confirmado` (`fecha`, `hora`, `bloqueo_horario`),
  KEY `idx_turno_estado` (`estado`),
  KEY `idx_turno_fecha` (`fecha`, `hora`),
  KEY `idx_turno_cliente` (`cliente_id`),
  KEY `idx_turno_vehiculo` (`vehiculo_id`),
  KEY `idx_turno_servicio` (`servicio_id`),
  KEY `idx_turno_paquete` (`paquete_id`),
  CONSTRAINT `fk_turno_cliente` FOREIGN KEY (`cliente_id`)
    REFERENCES `clientes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_turno_vehiculo` FOREIGN KEY (`vehiculo_id`)
    REFERENCES `vehiculos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_turno_servicio` FOREIGN KEY (`servicio_id`)
    REFERENCES `servicios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_turno_paquete` FOREIGN KEY (`paquete_id`)
    REFERENCES `paquetes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Trabajos realizados (galería)
-- ---------------------------------------------------------------------
CREATE TABLE `trabajos` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titulo`        VARCHAR(150) NOT NULL,
  `descripcion`   TEXT NULL,
  `categoria`     VARCHAR(60)  NOT NULL DEFAULT 'General',
  `servicio_id`   INT UNSIGNED NULL DEFAULT NULL,
  `vehiculo`      VARCHAR(120) NULL DEFAULT NULL COMMENT 'Ej.: marca y modelo (opcional)',
  `fecha_trabajo` DATE NULL DEFAULT NULL,
  `destacado`     TINYINT(1) NOT NULL DEFAULT 0,
  `publicado`     TINYINT(1) NOT NULL DEFAULT 1,
  `orden`         INT NOT NULL DEFAULT 0,
  `creado_en`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_trabajo_publicado` (`publicado`, `orden`),
  KEY `idx_trabajo_servicio` (`servicio_id`),
  CONSTRAINT `fk_trabajo_servicio` FOREIGN KEY (`servicio_id`)
    REFERENCES `servicios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Fotografías de cada trabajo (general / antes / después)
-- ---------------------------------------------------------------------
CREATE TABLE `trabajo_fotos` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `trabajo_id`  INT UNSIGNED NOT NULL,
  `archivo`     VARCHAR(255) NOT NULL,
  `tipo`        ENUM('general','antes','despues') NOT NULL DEFAULT 'general',
  `texto_alt`   VARCHAR(200) NULL DEFAULT NULL,
  `orden`       INT NOT NULL DEFAULT 0,
  `creado_en`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_foto_trabajo` (`trabajo_id`, `tipo`, `orden`),
  CONSTRAINT `fk_foto_trabajo` FOREIGN KEY (`trabajo_id`)
    REFERENCES `trabajos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Consultas recibidas desde el formulario de contacto
-- ---------------------------------------------------------------------
CREATE TABLE `consultas` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`     VARCHAR(120) NOT NULL,
  `telefono`   VARCHAR(30)  NULL DEFAULT NULL,
  `email`      VARCHAR(150) NULL DEFAULT NULL,
  `mensaje`    TEXT NOT NULL,
  `leida`      TINYINT(1) NOT NULL DEFAULT 0,
  `ip_origen`  VARCHAR(45) NULL DEFAULT NULL,
  `creado_en`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_consulta_leida` (`leida`, `creado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Intentos de login (protección contra fuerza bruta)
-- ---------------------------------------------------------------------
CREATE TABLE `login_intentos` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip`         VARCHAR(45) NOT NULL,
  `usuario`    VARCHAR(50) NULL DEFAULT NULL,
  `intento_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_ip_fecha` (`ip`, `intento_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Configuración del negocio (clave / valor, editable desde el panel)
-- ---------------------------------------------------------------------
CREATE TABLE `configuracion` (
  `clave`     VARCHAR(60)  NOT NULL,
  `valor`     TEXT         NULL,
  `etiqueta`  VARCHAR(120) NOT NULL,
  `grupo`     VARCHAR(40)  NOT NULL DEFAULT 'general',
  `tipo`      ENUM('texto','textarea','numero','booleano','imagen','url') NOT NULL DEFAULT 'texto',
  `ayuda`     VARCHAR(255) NULL DEFAULT NULL,
  `orden`     INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  DATOS INICIALES
-- =====================================================================

-- Administrador inicial
--   Usuario: admin
--   Contraseña: NorDetailing2026!   (cambiala desde Panel > Configuración > Mi cuenta)
INSERT INTO `administradores` (`usuario`, `nombre`, `password_hash`) VALUES
('admin', 'Administrador', '$2y$10$0Qa7mL66pWTnB/TM8H6GK.8F1NVLHJXvT1xHcIVFMVzXRKLGSVnOa');

-- Servicios conocidos del negocio. Precios en NULL = "A consultar".
INSERT INTO `servicios` (`id`, `nombre`, `slug`, `descripcion_corta`, `descripcion`, `precio`, `icono`, `orden`, `activo`) VALUES
(1, 'Detailing interior', 'detailing-interior',
 'Limpieza profunda del habitáculo: tapizados, alfombras, plásticos y cada rincón del interior.',
 'Trabajamos el interior de tu vehículo con dedicación y cuidado, para devolverle una sensación de limpieza y orden. Contenido detallado editable desde el panel.',
 NULL, 'interior', 1, 1),
(2, 'Detailing exterior', 'detailing-exterior',
 'Lavado y cuidado minucioso de la carrocería, llantas y superficies exteriores.',
 'Un cuidado exterior pensado para respetar la pintura y resaltar la presentación de tu vehículo. Contenido detallado editable desde el panel.',
 NULL, 'exterior', 2, 1),
(3, 'Pulido de carrocería y abrillantado', 'pulido-de-carroceria',
 'Pulido y abrillantado de la pintura para recuperar profundidad, reflejo y brillo.',
 'Corrección y abrillantado de la carrocería para mejorar el aspecto de la pintura. Contenido detallado editable desde el panel.',
 NULL, 'pulido', 3, 1),
(4, 'Pulido de ópticas', 'pulido-de-opticas',
 'Recuperamos la transparencia de los faros opacos o amarillentos.',
 'Pulido de ópticas para mejorar la transparencia y la presentación de los faros. Contenido detallado editable desde el panel.',
 NULL, 'opticas', 4, 1);

-- Paquetes históricos. Contenido y precios a completar por el negocio.
INSERT INTO `paquetes` (`id`, `nombre`, `slug`, `descripcion`, `items_extra`, `precio`, `destacado`, `orden`, `activo`) VALUES
(1, 'Básica', 'basica',  'Descripción del paquete Básica (editar desde el panel).', NULL, NULL, 0, 1, 1),
(2, 'Premium', 'premium', 'Descripción del paquete Premium (editar desde el panel).', NULL, NULL, 1, 2, 1),
(3, 'Élite', 'elite',    'Descripción del paquete Élite (editar desde el panel).', NULL, NULL, 0, 3, 1);

-- Sin servicios asociados por defecto: se definen desde Panel > Paquetes.

-- Horarios disponibles: SIN datos iniciales. Se cargan desde Panel > Disponibilidad.
-- Mientras no haya horarios cargados, el cliente indica su horario preferido libremente.

-- Configuración del negocio
INSERT INTO `configuracion` (`clave`, `valor`, `etiqueta`, `grupo`, `tipo`, `ayuda`, `orden`) VALUES
('nombre_comercial', 'Nör Detailing', 'Nombre comercial', 'general', 'texto', NULL, 1),
('eslogan', 'Devolvemos el brillo original a tu vehículo', 'Frase de marca', 'general', 'texto', NULL, 2),
('hero_texto', 'Detailing, cuidado y atención personalizada para que tu vehículo luzca en su mejor versión.', 'Texto principal (portada)', 'general', 'textarea', NULL, 3),
('hero_imagen', '', 'Imagen de portada', 'general', 'imagen', 'Recomendado: foto horizontal de al menos 1920 px de ancho. Si está vacío se usa la ilustración por defecto.', 4),
('sobre_titulo', 'El resultado está en los detalles.', 'Título "Sobre nosotros"', 'general', 'texto', NULL, 5),
('sobre_texto', 'Nör Detailing es un emprendimiento de cuidado automotor de General Roca, Río Negro. Trabajamos con dedicación y atención personalizada para mejorar la presentación y el cuidado de cada vehículo.', 'Texto de presentación', 'general', 'textarea', NULL, 6),

('whatsapp', '5492984886190', 'WhatsApp (formato internacional)', 'contacto', 'texto', 'Solo números, con código de país y área. Ej.: 549 + característica + número. VERIFICAR antes de publicar.', 10),
('whatsapp_mensaje', 'Hola Nör Detailing, quisiera consultar por un turno.', 'Mensaje predeterminado de WhatsApp', 'contacto', 'texto', NULL, 11),
('telefono_visible', '2984 886190', 'Teléfono visible', 'contacto', 'texto', 'Cómo se muestra el número en la web. VERIFICAR antes de publicar.', 12),
('instagram', 'nor.detailing.rn', 'Usuario de Instagram (sin @)', 'contacto', 'texto', NULL, 13),
('email', '', 'Correo electrónico', 'contacto', 'texto', 'Opcional. Si está vacío no se muestra.', 14),
('ubicacion', 'General Roca, Río Negro, Argentina', 'Ubicación general', 'contacto', 'texto', NULL, 15),
('direccion', '', 'Dirección física', 'contacto', 'texto', 'Opcional. Si está vacío no se muestra.', 16),
('horarios_texto', 'Atención con turno previo, principalmente los fines de semana.', 'Horarios de atención (texto)', 'contacto', 'textarea', 'Texto libre que se muestra en Contacto y en el pie de página.', 17),
('retiro_domicilio', '1', 'Ofrecer retiro y entrega a domicilio', 'contacto', 'booleano', NULL, 18),
('retiro_domicilio_texto', 'Podemos retirar tu vehículo de tu domicilio y volver a entregarlo, coordinando previamente.', 'Texto de retiro a domicilio', 'contacto', 'textarea', NULL, 19),

('mostrar_precios', '1', 'Mostrar precios en la web', 'precios', 'booleano', 'Si un servicio o paquete no tiene precio, se muestra "A consultar".', 30),
('moneda', '$', 'Símbolo de moneda', 'precios', 'texto', NULL, 31),
('nota_precios', '', 'Aclaración sobre precios', 'precios', 'textarea', 'Opcional. Ej.: condiciones, variaciones según tamaño del vehículo, etc.', 32),

('turnos_activos', '1', 'Recibir solicitudes de turno online', 'turnos', 'booleano', NULL, 40),
('turnos_dias_max', '60', 'Días máximos de anticipación para reservar', 'turnos', 'numero', NULL, 41),
('turnos_dias_atencion', '0,6', 'Días de atención (si no hay horarios cargados)', 'turnos', 'texto', 'Números separados por coma: 0=domingo, 1=lunes ... 6=sábado.', 42),
('turnos_mensaje_confirmacion', 'Recibimos tu solicitud. Te vamos a contactar por WhatsApp para confirmar el turno.', 'Mensaje al enviar la solicitud', 'turnos', 'textarea', NULL, 43),

('seo_titulo', 'Nör Detailing | Detailing automotor en General Roca, Río Negro', 'Título SEO (inicio)', 'seo', 'texto', NULL, 50),
('seo_descripcion', 'Detailing interior y exterior, pulido de carrocería y pulido de ópticas en General Roca, Río Negro. Turnos con atención personalizada.', 'Meta descripción', 'seo', 'textarea', 'Ideal: entre 120 y 160 caracteres.', 51),
('sitio_url', '', 'URL pública del sitio', 'seo', 'url', 'Ej.: https://www.nordetailing.com.ar (se usa en Open Graph y sitemap). Vacío = detectar automáticamente.', 52);
