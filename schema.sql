-- Elimina la base de datos si ya existe para empezar de cero
DROP DATABASE IF EXISTS incidencias_db;

-- Crea la nueva base de datos con el cotejamiento correcto para español
CREATE DATABASE incidencias_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Selecciona la base de datos para trabajar en ella
USE incidencias_db;


-- Tabla para los catálogos (Provincias, Municipios, Barrios, Tipos de Incidencia)
CREATE TABLE provincias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE municipios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    provincia_id INT NOT NULL,
    FOREIGN KEY (provincia_id) REFERENCES provincias(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE barrios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    municipio_id INT NOT NULL,
    FOREIGN KEY (municipio_id) REFERENCES municipios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tipos_incidencia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;


-- Tabla para los usuarios de la aplicación
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NULL, -- Nulo para usuarios de Google/Office
    google_id VARCHAR(255) NULL UNIQUE,
    rol ENUM('reportero', 'validador') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- Tabla principal de incidencias, ahora con todos los campos del mandato
CREATE TABLE incidents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    descripcion TEXT,
    
    -- Campos de Fecha
    fecha_ocurrencia DATETIME NOT NULL,
    fecha_reporte TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Campos de Localización (relacionados a los catálogos)
    provincia_id INT NOT NULL,
    municipio_id INT NOT NULL,
    barrio_id INT NULL,
    latitud DECIMAL(10, 8) NOT NULL,
    longitud DECIMAL(11, 8) NOT NULL,

    -- Campos de Datos del Hecho
    tipo_id INT NOT NULL,
    muertos INT DEFAULT 0,
    heridos INT DEFAULT 0,
    perdida_estimada DECIMAL(15, 2) NULL,
    link_social VARCHAR(255) NULL,

    -- Campos de Gestión (relacionados al usuario y al flujo de validación)
    usuario_id INT NOT NULL,
    estado ENUM('pendiente', 'publicada', 'rechazada') DEFAULT 'pendiente' NOT NULL,

    -- Definición de las relaciones (Foreign Keys)
    FOREIGN KEY (provincia_id) REFERENCES provincias(id),
    FOREIGN KEY (municipio_id) REFERENCES municipios(id),
    FOREIGN KEY (barrio_id) REFERENCES barrios(id),
    FOREIGN KEY (tipo_id) REFERENCES tipos_incidencia(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;


-- Tabla para las fotos de las incidencias
CREATE TABLE incident_photos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incident_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (incident_id) REFERENCES incidents(id) ON DELETE CASCADE
) ENGINE=InnoDB;


-- Tablas para las funcionalidades extra del modal
CREATE TABLE comentarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incident_id INT NOT NULL,
    usuario_id INT NOT NULL,
    comentario TEXT NOT NULL,
    fecha_comentario TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (incident_id) REFERENCES incidents(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE sugerencias_correccion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incident_id INT NOT NULL,
    usuario_id INT NOT NULL,
    campo_corregir VARCHAR(50) NOT NULL, -- ej: 'muertos', 'heridos', 'perdida_estimada'
    valor_sugerido VARCHAR(255) NOT NULL,
    estado ENUM('pendiente', 'aprobada', 'rechazada') DEFAULT 'pendiente',
    fecha_sugerencia TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (incident_id) REFERENCES incidents(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;


-- Creación de índices para mejorar el rendimiento de las búsquedas
CREATE INDEX idx_incidents_geo ON incidents(latitud, longitud);
CREATE INDEX idx_incidents_estado ON incidents(estado);
CREATE INDEX idx_incidents_tipo ON incidents(tipo_id);