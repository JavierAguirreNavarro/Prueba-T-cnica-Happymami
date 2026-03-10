-- =================================================================
-- Script SQL para crear la base de datos del sistema de pedidos
-- Happymami - Sistema de Gestión de Pedidos
-- 
-- Este script crea:
-- - La base de datos con encoding UTF-8
-- - 4 tablas principales con relaciones
-- - Datos de ejemplo para testing
-- - Vistas para consultas comunes
-- =================================================================

CREATE DATABASE IF NOT EXISTS happymami_db 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE happymami_db;

-- ========================================
-- TABLA: clientes
-- ========================================
-- Información de los clientes que realizan pedidos
CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,  -- UNIQUE previene duplicados
    telefono VARCHAR(20),
    direccion TEXT NOT NULL COMMENT 'Dirección para facturación y envío',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)  -- Índice para búsquedas rápidas por email
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- TABLA: productos
-- ========================================
-- Catálogo de productos disponibles para la venta
CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10, 2) NOT NULL,  -- Precio actual del catálogo (puede cambiar)
    stock INT NOT NULL DEFAULT 0,    -- Control de inventario
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_nombre (nombre),
    CONSTRAINT chk_precio_positivo CHECK (precio >= 0),
    CONSTRAINT chk_stock_positivo CHECK (stock >= 0)  -- El stock nunca puede ser negativo
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- TABLA: pedidos
-- ========================================
-- Cabecera de los pedidos (info general del pedido)
CREATE TABLE IF NOT EXISTS pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    fecha_pedido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10, 2) NOT NULL DEFAULT 0,  -- Total calculado del pedido
    estado ENUM('pendiente', 'procesando', 'enviado', 'entregado', 'cancelado') DEFAULT 'pendiente',
    notas TEXT,  -- Notas del cliente (opcionales)
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,  -- Si borro cliente, borro sus pedidos
    INDEX idx_cliente (cliente_id),
    INDEX idx_fecha (fecha_pedido),
    INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- TABLA: pedido_detalles
-- ========================================
-- Esta tabla es CLAVE para el precio histórico
-- Guardo precio_unitario al momento de la compra, NO uso foreign key al precio actual
-- Así, si mañana el producto sube de precio, los pedidos antiguos mantienen su precio original
CREATE TABLE IF NOT EXISTS pedido_detalles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10, 2) NOT NULL,  -- Este campo implementa el PRECIO HISTÓRICO
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE RESTRICT,  -- RESTRICT evita borrar productos con pedidos
    INDEX idx_pedido (pedido_id),
    INDEX idx_producto (producto_id),
    CONSTRAINT chk_cantidad_positiva CHECK (cantidad > 0),
    CONSTRAINT chk_precio_unitario_positivo CHECK (precio_unitario >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- DATOS DE EJEMPLO
-- ========================================
-- Estos datos son para testing y demostración
INSERT INTO productos (nombre, descripcion, precio, stock) VALUES
('Biberón 150ml', 'Biberón compacto de 150ml, ideal para primeros días del bebé', 12.99, 30),
('Biberón 250ml', 'Biberón de alta calidad de 250ml, libre de BPA, diseño ergonómico ideal para bebés de 0-6 meses', 15.99, 50),
('Tetina flujo lento', 'Tetina de silicona suave con flujo lento, perfecta para recién nacidos y lactantes', 8.50, 100),
('Tetina flujo medio', 'Tetina de silicona con flujo medio, recomendada para bebés de 3-6 meses', 9.00, 75);

INSERT INTO clientes (nombre, email, telefono, direccion) VALUES
('María García López', 'maria.garcia@example.com', '+34 666 123 456', 'Calle Mayor 123, 28013 Madrid'),
('Juan Pérez Martínez', 'juan.perez@example.com', '+34 677 987 654', 'Avenida del Sol 45, 08001 Barcelona');

-- ========================================
-- VISTAS PARA CONSULTAS FRECUENTES
-- ========================================
-- Estas vistas simplifican las queries más comunes

-- Vista para ver pedidos con info del cliente
CREATE OR REPLACE VIEW vista_pedidos_clientes AS
SELECT 
    p.id AS pedido_id,
    p.fecha_pedido,
    p.total,
    p.estado,
    c.id AS cliente_id,
    c.nombre AS cliente_nombre,
    c.email AS cliente_email,
    c.telefono AS cliente_telefono
FROM pedidos p
INNER JOIN clientes c ON p.cliente_id = c.id;

-- Vista para ver detalles de pedidos con info del producto
CREATE OR REPLACE VIEW vista_pedido_detalles AS
SELECT 
    pd.id AS detalle_id,
    pd.pedido_id,
    pd.cantidad,
    pd.precio_unitario,
    pd.subtotal,
    pr.id AS producto_id,
    pr.nombre AS producto_nombre,
    pr.descripcion AS producto_descripcion
FROM pedido_detalles pd
INNER JOIN productos pr ON pd.producto_id = pr.id;
