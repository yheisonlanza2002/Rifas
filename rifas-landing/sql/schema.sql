-- ============================================================
-- LANDING HUB — esquema landing_db (Fase 0)
-- ============================================================
CREATE DATABASE IF NOT EXISTS landing_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE landing_db;

-- Usuarios del panel de la landing
CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  name VARCHAR(120) NOT NULL,
  status ENUM('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Catálogo de sistemas (spokes)
CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(80) NOT NULL UNIQUE,
  description TEXT NULL,
  api_url VARCHAR(255) NOT NULL,
  app_url VARCHAR(255) NOT NULL,
  platform_key VARCHAR(255) NOT NULL DEFAULT '',
  status ENUM('ACTIVE','COMING_SOON') NOT NULL DEFAULT 'COMING_SOON',
  demo_email VARCHAR(150) NULL,
  demo_password VARCHAR(150) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Pedidos de suscripción (cobro manual)
CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(20) NOT NULL UNIQUE,
  product_id INT NOT NULL,
  plan_code VARCHAR(20) NOT NULL,
  plan_name VARCHAR(100) NULL,
  billing_cycle ENUM('MONTHLY','YEARLY') NOT NULL DEFAULT 'MONTHLY',
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency VARCHAR(10) NOT NULL DEFAULT 'COP',
  company_name VARCHAR(180) NOT NULL,
  document_type VARCHAR(10) NULL,
  document_number VARCHAR(30) NULL,
  phone VARCHAR(30) NULL,
  admin_name VARCHAR(120) NOT NULL,
  admin_last_name VARCHAR(120) NULL,
  admin_email VARCHAR(150) NOT NULL,
  payment_method VARCHAR(40) NULL,
  payment_reference VARCHAR(120) NULL,
  status ENUM('AWAITING_PAYMENT','PAYMENT_REPORTED','ACTIVE','REJECTED','CANCELLED') NOT NULL DEFAULT 'AWAITING_PAYMENT',
  product_folio VARCHAR(40) NULL,
  product_response JSON NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  approved_at TIMESTAMP NULL,
  CONSTRAINT fk_orders_product FOREIGN KEY (product_id) REFERENCES products(id),
  INDEX idx_orders_status (status),
  INDEX idx_orders_folio (product_folio)
) ENGINE=InnoDB;

-- Ajustes del hub (datos bancarios, etc.)
CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(80) NOT NULL PRIMARY KEY,
  `value` TEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- SEEDS
-- ============================================================

-- Admin del panel
INSERT INTO admins (email, password_hash, name, status) VALUES
('admin@plataforma.com', '$2y$10$csDWlqKplvs4XFdk7zG2g.BGQe4P/ZsU6SoYoM3JMYCXxqjgimCSu', 'Administrador Hub', 'ACTIVE')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Productos
INSERT INTO products (name, slug, description, api_url, app_url, platform_key, status, demo_email, demo_password, sort_order) VALUES
('Rifas', 'rifas', 'Plataforma profesional para crear, vender y administrar rifas en línea.', 'http://localhost/Rifas/public/api/v1', 'http://localhost/Rifas/public', 'pk_live_dee465dd9df6cef888067870d19732c2c502ae35ef133690', 'ACTIVE', 'demo@rifas.com', 'demo123', 1),
('Farmacia', 'farmacia', 'Sistema de punto de venta e inventario para farmacias. Próximamente.', 'http://localhost/Rifas/public/api/v1', 'http://localhost/Rifas/public', '', 'COMING_SOON', NULL, NULL, 2),
('Canchas', 'canchas', 'Reserva y administración de canchas deportivas. Próximamente.', 'http://localhost/Rifas/public/api/v1', 'http://localhost/Rifas/public', '', 'COMING_SOON', NULL, NULL, 3)
ON DUPLICATE KEY UPDATE description = VALUES(description);

-- Ajustes: datos bancarios (placeholders editables desde el panel)
INSERT INTO settings (`key`, `value`) VALUES
('bank_nequi_number', '300 000 0000'),
('bank_nequi_holder', 'Plataforma S.A.S.'),
('bank_name', 'Bancolombia'),
('bank_account', '000-000000-00'),
('bank_type', 'Cuenta corriente'),
('bank_holder', 'Plataforma S.A.S.')
ON DUPLICATE KEY UPDATE `value` = `value`;
