-- ============================================================
-- Fase 1 — comprobante, notificaciones, outbox, pasarelas
-- (ejecutar después de schema.sql)
-- ============================================================
USE landing_db;

-- Comprobante de pago
ALTER TABLE orders
  ADD COLUMN comprobante_path VARCHAR(255) NULL AFTER payment_reference,
  ADD COLUMN comprobante_orig VARCHAR(255) NULL AFTER comprobante_path;

-- Notificaciones del panel
CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(80) NOT NULL,
  title VARCHAR(180) NOT NULL,
  body VARCHAR(500) NULL,
  order_id INT NULL,
  url VARCHAR(255) NULL,
  read_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notif_read (read_at),
  INDEX idx_notif_order (order_id),
  CONSTRAINT fk_notif_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Emails salientes
CREATE TABLE IF NOT EXISTS outbox_emails (
  id INT AUTO_INCREMENT PRIMARY KEY,
  to_email VARCHAR(150) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  body_html TEXT NOT NULL,
  status ENUM('PENDING','SENT','FAILED') NOT NULL DEFAULT 'PENDING',
  error VARCHAR(500) NULL,
  sent_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_outbox_status (status)
) ENGINE=InnoDB;

-- Ajustes: pasarelas (campos listos para futuro) + SMTP
INSERT INTO settings (`key`, `value`) VALUES
('gateway_driver', 'manual'),
('wompi_public_key', ''),
('wompi_private_key', ''),
('wompi_events_key', ''),
('mp_public_key', ''),
('mp_access_token', ''),
('payu_merchant_id', ''),
('payu_api_key', ''),
('payu_account_id', ''),
('smtp_host', ''),
('smtp_port', '587'),
('smtp_user', ''),
('smtp_pass', ''),
('smtp_from', ''),
('smtp_from_name', 'Plataforma')
ON DUPLICATE KEY UPDATE `value` = `value`;
