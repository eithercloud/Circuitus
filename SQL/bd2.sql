-- Crear la base de datos
CREATE DATABASE IF NOT EXISTS circuitus;
USE circuitus;

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS usuario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    apellido VARCHAR(255) NOT NULL,
    correo VARCHAR(255) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,  -- ⚠️ Se cambió "contraseña" a "contrasena"
    ubicacion TEXT,
    semestre VARCHAR(50),
    escuela VARCHAR(255),
    telefono VARCHAR(15) NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de componentes
CREATE TABLE IF NOT EXISTS componente (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre TEXT NOT NULL,
    tipo TEXT NOT NULL,  
    descripcion TEXT,
    estado ENUM('Nuevo', 'Usado', 'Defectuoso') NOT NULL,  -- ✅ Reemplazado CHECK por ENUM
    precio_diario DECIMAL(10,2) NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    disponibilidad BOOLEAN DEFAULT TRUE,
    imagen BLOB, 
    id_propietario INT NOT NULL,
    FOREIGN KEY (id_propietario) REFERENCES usuario(id) ON DELETE CASCADE
);

-- Tabla de alquileres
CREATE TABLE IF NOT EXISTS alquiler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_componente INT NOT NULL,
    id_alquilador INT NOT NULL,  
    fecha_inicio DATETIME NOT NULL,
    fecha_fin DATETIME NOT NULL,
    costo_total DECIMAL(10,2) NOT NULL,  
    FOREIGN KEY (id_componente) REFERENCES componente(id) ON DELETE CASCADE,
    FOREIGN KEY (id_alquilador) REFERENCES usuario(id) ON DELETE CASCADE  
);

-- Tabla de reseñas
CREATE TABLE IF NOT EXISTS resena (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_alquilador INT NOT NULL,  
    id_componente INT NOT NULL,
    calificacion INT CHECK (calificacion BETWEEN 1 AND 5),
    comentario TEXT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_alquilador) REFERENCES usuario(id) ON DELETE CASCADE,  
    FOREIGN KEY (id_componente) REFERENCES componente(id) ON DELETE CASCADE
);

-- Tabla de mensajes
CREATE TABLE IF NOT EXISTS mensaje (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_emisor INT NOT NULL,
    id_receptor INT NOT NULL,
    mensaje TEXT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_emisor) REFERENCES usuario(id) ON DELETE CASCADE,
    FOREIGN KEY (id_receptor) REFERENCES usuario(id) ON DELETE CASCADE
);

-- Tabla de pagos (Mercado Pago)
CREATE TABLE IF NOT EXISTS pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_pago_mp BIGINT NOT NULL UNIQUE, 
    id_publicacion INT NOT NULL,       
    id_usuario INT NOT NULL,           
    email_comprador VARCHAR(255) NOT NULL,
    monto DECIMAL(10, 2) NOT NULL,
    fecha_pago DATETIME NOT NULL,
    estado VARCHAR(50) NOT NULL,
    FOREIGN KEY (id_publicacion) REFERENCES componente(id),
    FOREIGN KEY (id_usuario) REFERENCES usuario(id)
);

-- Tabla de notificaciones
CREATE TABLE IF NOT EXISTS notificaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,  
    mensaje TEXT NOT NULL,    
    leida BOOLEAN DEFAULT 0,  
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,  
    FOREIGN KEY (id_usuario) REFERENCES usuario(id) ON DELETE CASCADE
);

-- Tabla de chats
CREATE TABLE IF NOT EXISTS chats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario_1 INT NOT NULL,
    id_usuario_2 INT NOT NULL,
    fecha_inicio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario_1) REFERENCES usuario(id),
    FOREIGN KEY (id_usuario_2) REFERENCES usuario(id)
);

-- Tabla de favoritos
CREATE TABLE IF NOT EXISTS favoritos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_componente INT NOT NULL,
    fecha_agregado DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id),
    FOREIGN KEY (id_componente) REFERENCES componente(id)
);

-- Tabla de contacto (para soporte o dudas)
CREATE TABLE IF NOT EXISTS contacto (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    mensaje TEXT NOT NULL,
    archivo VARCHAR(255),
    fecha_envio DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id)
);

-- Tabla de sesiones
CREATE TABLE IF NOT EXISTS sesiones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    fecha_inicio DATETIME NOT NULL,
    fecha_fin DATETIME,
    ip VARCHAR(45),
    dispositivo VARCHAR(100),
    FOREIGN KEY (id_usuario) REFERENCES usuario(id)
);

-- Tabla de administradores
CREATE TABLE IF NOT EXISTS administrador (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(100) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
