-- Seeds de pedidos de ejemplo (estadísticas del dashboard)
-- Ejecutar solo si no hay ORD-SEED01
USE landing_db;

DELIMITER $$

CREATE PROCEDURE seed_orders_if_empty()
BEGIN
  DECLARE v_count INT;
  SELECT COUNT(*) INTO v_count FROM orders WHERE order_code = 'ORD-SEED01';

  IF v_count = 0 THEN
    INSERT INTO orders (order_code, product_id, plan_code, plan_name, billing_cycle, amount, currency,
      company_name, document_type, document_number, phone,
      admin_name, admin_last_name, admin_email,
      payment_method, payment_reference, status, product_folio, approved_at, created_at)
    VALUES
    ('ORD-SEED01', 1, 'NORMAL', 'Normal', 'MONTHLY', 79000, 'COP',
      'Rifas La 14', 'CC', '1012345678', '3001112233',
      'Carlos', 'Gomez', 'carlos@la14.com',
      'Nequi', 'NEQ-1001', 'ACTIVE', 'RF-SEED001', NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 6 DAY),
    ('ORD-SEED02', 1, 'BASIC', 'Basico', 'MONTHLY', 49000, 'COP',
      'Rifas El Dorado', 'NIT', '900123456', '3002223344',
      'Maria', 'Lopez', 'maria@dorado.com',
      'Transferencia', 'TRX-2002', 'ACTIVE', 'RF-SEED002', NOW() - INTERVAL 12 DAY, NOW() - INTERVAL 13 DAY),
    ('ORD-SEED03', 1, 'PREMIUM', 'Premium', 'YEARLY', 790000, 'COP',
      'Rifas Pro', 'NIT', '900987654', '3003334455',
      'Jose', 'Martinez', 'jose@pro.com',
      'Nequi', 'NEQ-3003', 'ACTIVE', 'RF-SEED003', NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 21 DAY),
    ('ORD-SEED04', 1, 'NORMAL', 'Normal', 'MONTHLY', 79000, 'COP',
      'Rifas Suerte', 'CC', '1098765432', '3004445566',
      'Ana', 'Torres', 'ana@suerte.com',
      'Nequi', 'NEQ-4004', 'ACTIVE', 'RF-SEED004', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 4 DAY),
    ('ORD-SEED05', 1, 'BASIC', 'Basico', 'MONTHLY', 49000, 'COP',
      'Rifas Fiesta', 'CC', '1055566677', '3005556677',
      'Pedro', 'Ramirez', 'pedro@fiesta.com',
      'Efectivo', 'EF-5005', 'ACTIVE', 'RF-SEED005', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 2 DAY),
    ('ORD-SEED06', 1, 'NORMAL', 'Normal', 'MONTHLY', 79000, 'COP',
      'Rifas Carnaval', 'CC', '1077788899', '3006667788',
      'Laura', 'Diaz', 'laura@carnaval.com',
      'Nequi', NULL, 'AWAITING_PAYMENT', 'RF-SEED006', NULL, NOW() - INTERVAL 5 HOUR),
    ('ORD-SEED07', 1, 'PREMIUM', 'Premium', 'MONTHLY', 99000, 'COP',
      'Rifas Champion', 'NIT', '900555444', '3007778899',
      'Miguel', 'Soto', 'miguel@champion.com',
      'Transferencia', 'TRX-7007', 'PAYMENT_REPORTED', 'RF-SEED007', NULL, NOW() - INTERVAL 2 DAY),
    ('ORD-SEED08', 1, 'BASIC', 'Basico', 'YEARLY', 490000, 'COP',
      'Rifas Local', 'CC', '1044433322', '3008889900',
      'Sofia', 'Herrera', 'sofia@local.com',
      'Nequi', 'NEQ-8008', 'PAYMENT_REPORTED', 'RF-SEED008', NULL, NOW() - INTERVAL 8 HOUR),
    ('ORD-SEED09', 1, 'NORMAL', 'Normal', 'MONTHLY', 79000, 'COP',
      'Rifas Norte', 'CC', '1022211100', '3009990011',
      'Andres', 'Castro', 'andres@norte.com',
      'Nequi', 'NEQ-9009', 'ACTIVE', 'RF-SEED009', NOW() - INTERVAL 8 DAY, NOW() - INTERVAL 9 DAY),
    ('ORD-SEED10', 1, 'BASIC', 'Basico', 'MONTHLY', 49000, 'COP',
      'Rifas Sur', 'CC', '1033322211', '3000011223',
      'Carmen', 'Vega', 'carmen@sur.com',
      'Efectivo', 'EF-1010', 'REJECTED', 'RF-SEED010', NULL, NOW() - INTERVAL 15 DAY);

    INSERT INTO notifications (type, title, body, order_id, url, created_at)
    SELECT 'payment_reported', CONCAT('Pago por verificar: ', o.order_code),
      CONCAT(o.company_name, ' · ', IFNULL(o.payment_method,''), ' · ', IFNULL(o.payment_reference,'')),
      o.id, CONCAT('pedido.php?code=', o.order_code), o.created_at
    FROM orders o
    WHERE o.order_code IN ('ORD-SEED07','ORD-SEED08');
  END IF;
END$$

DELIMITER ;

CALL seed_orders_if_empty();
DROP PROCEDURE seed_orders_if_empty;
