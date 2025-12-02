-- database.sql
CREATE DATABASE IF NOT EXISTS proyecto_agenda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE proyecto_agenda;

-- Tabla usuarios
CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre_de_usuario VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  token VARCHAR(255) DEFAULT NULL
);

-- Tabla contactos
CREATE TABLE IF NOT EXISTS contactos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  apellido VARCHAR(100) DEFAULT NULL,
  telefono VARCHAR(20) NOT NULL,
  email VARCHAR(120) DEFAULT NULL,
  direccion VARCHAR(255) DEFAULT NULL,
  notas TEXT DEFAULT NULL,
  fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Índices para búsqueda
CREATE INDEX idx_contactos_nombre ON contactos (nombre);
CREATE INDEX idx_contactos_apellido ON contactos (apellido);
CREATE INDEX idx_contactos_telefono ON contactos (telefono);

