-- base de datos de fit zone
-- se importa en phpmyadmin
CREATE DATABASE IF NOT EXISTS fitzone_tienda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fitzone_tienda;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS suscripciones;
DROP TABLE IF EXISTS avisos;
DROP TABLE IF EXISTS perfiles;
DROP TABLE IF EXISTS administradores;
DROP TABLE IF EXISTS promociones;
DROP TABLE IF EXISTS cupones;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS prendas;
DROP TABLE IF EXISTS usuarios;

CREATE TABLE usuarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL,
    clave VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE prendas (
    id VARCHAR(50) NOT NULL,
    nombre VARCHAR(160) NOT NULL,
    precio INT UNSIGNED NOT NULL,
    categoria VARCHAR(80) NOT NULL,
    color VARCHAR(80) NOT NULL,
    uso VARCHAR(80) NOT NULL,
    detalle TEXT NOT NULL,
    orden INT NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pedidos (
    id VARCHAR(40) NOT NULL,
    propietario VARCHAR(100) NOT NULL,
    usuario INT UNSIGNED NULL,
    intento VARCHAR(100) NOT NULL,
    contenido LONGTEXT NOT NULL,
    destino LONGTEXT NOT NULL,
    modo VARCHAR(30) NOT NULL,
    total INT NOT NULL,
    estado VARCHAR(80) NOT NULL,
    creado TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    sesion_pago VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pedidos_propietario_intento (propietario, intento),
    KEY ix_pedidos_usuario (usuario),
    KEY ix_pedidos_creado (creado),
    CONSTRAINT fk_pedidos_usuario FOREIGN KEY (usuario) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cupones (
    codigo VARCHAR(24) NOT NULL,
    porcentaje TINYINT UNSIGNED NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE promociones (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(90) NOT NULL,
    prenda VARCHAR(50) NOT NULL,
    porcentaje TINYINT UNSIGNED NOT NULL,
    activa TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY ix_promociones_prenda (prenda),
    CONSTRAINT fk_promociones_prenda FOREIGN KEY (prenda) REFERENCES prendas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE perfiles (
    usuario INT UNSIGNED NOT NULL,
    foto LONGBLOB NOT NULL,
    tipo VARCHAR(100) NOT NULL,
    PRIMARY KEY (usuario),
    CONSTRAINT fk_perfiles_usuario FOREIGN KEY (usuario) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE administradores (
    usuario INT UNSIGNED NOT NULL,
    PRIMARY KEY (usuario),
    CONSTRAINT fk_administradores_usuario FOREIGN KEY (usuario) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE avisos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    propietario VARCHAR(100) NULL,
    usuario INT UNSIGNED NULL,
    texto TEXT NOT NULL,
    creado TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_avisos_usuario (usuario),
    KEY ix_avisos_creado (creado),
    CONSTRAINT fk_avisos_usuario FOREIGN KEY (usuario) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- celulares que activaron las notificaciones
CREATE TABLE suscripciones (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    huella CHAR(64) NOT NULL,
    endpoint TEXT NOT NULL,
    p256dh VARCHAR(200) NOT NULL,
    auth VARCHAR(100) NOT NULL,
    propietario VARCHAR(100) NULL,
    usuario INT UNSIGNED NULL,
    actualizado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_suscripciones_huella (huella),
    KEY ix_suscripciones_propietario (propietario),
    KEY ix_suscripciones_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;


INSERT INTO prendas (id,nombre,precio,categoria,color,uso,detalle,orden) VALUES
('1','Playera dry fit Essential',499,'Hombre','Grafito','Entrenamiento','Tela ligera de secado rápido para entrenar con libertad.',10),
('2','Leggings compresión Move',749,'Mujer','Negro','Training','Cintura alta y soporte cómodo para tus sesiones de fuerza.',20),
('3','Top deportivo Flex',599,'Mujer','Vino','Training','Soporte medio y tejido transpirable para moverte con confianza.',30),
('4','Short running Sprint',429,'Hombre','Azul','Running','Short ligero con cintura ajustable para correr sin distracciones.',40),
('5','Conjunto deportivo Studio',1099,'Mujer','Verde salvia','Athleisure','Conjunto coordinado para entrenar y continuar tu día.',50),
('6','Sudadera Training Core',899,'Hombre','Negro','Entrenamiento','Capa suave y versátil para calentar y entrenar.',60),
('7','Playera deportiva Aura',449,'Mujer','Coral','Running','Playera de corte cómodo, fresca y lista para correr.',70),
('8','Jogger deportivo Active',799,'Hombre','Gris','Athleisure','Pantalón jogger elástico con ajuste cómodo para todo el día.',80);
INSERT INTO promociones (titulo,prenda,porcentaje,activa) VALUES ('Oferta de temporada','7',20,1);
INSERT INTO avisos (propietario,usuario,texto) VALUES (NULL,NULL,'Fit Zone: conoce las prendas deportivas en tendencia y las ofertas activas.');

