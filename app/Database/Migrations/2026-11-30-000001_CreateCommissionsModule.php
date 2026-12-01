<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCommissionsModule extends Migration
{
    public function up()
    {
        // ── 1. sales.seller_id: quién registró la venta (POS) ──
        $this->forge->addColumn('sales', [
            'seller_id' => [
                'type'       => 'BIGINT',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'participant_id',
            ],
        ]);
        $this->db->query('ALTER TABLE sales ADD INDEX idx_sales_seller (seller_id)');
        $this->db->query('
            ALTER TABLE sales
            ADD CONSTRAINT fk_sales_seller
            FOREIGN KEY (seller_id) REFERENCES users (id)
            ON DELETE SET NULL ON UPDATE CASCADE
        ');

        // ── 2. commission_configs: modo de pago por empleado ──
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'uuid'           => ['type' => 'CHAR', 'constraint' => 36, 'null' => false],
            'company_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => false],
            'user_id'        => ['type' => 'BIGINT', 'unsigned' => true, 'null' => false],
            'payment_mode'   => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => 'PER_TICKET'],
            'rate_type'      => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => 'PERCENT'],
            'percent'        => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'fixed_amount'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'daily_amount'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'salary_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => 'ACTIVE'],
            'created_at'     => ['type' => 'DATETIME', 'null' => false],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'user_id']);
        $this->forge->addKey('company_id');
        $this->forge->createTable('commission_configs', true);
        $this->db->query('
            ALTER TABLE commission_configs
            ADD CONSTRAINT fk_commission_configs_company
            FOREIGN KEY (company_id) REFERENCES companies (id) ON UPDATE CASCADE
        ');
        $this->db->query('
            ALTER TABLE commission_configs
            ADD CONSTRAINT fk_commission_configs_user
            FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE CASCADE
        ');

        // ── 3. commissions: ledger generado (solo ventas totalmente pagadas) ──
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'uuid'         => ['type' => 'CHAR', 'constraint' => 36, 'null' => false],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => false],
            'seller_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => false],
            'sale_id'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'period_date'  => ['type' => 'DATE', 'null' => false],
            'day_key'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'base_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => false, 'default' => 0],
            'rate'         => ['type' => 'DECIMAL', 'constraint' => '15,4', 'null' => true],
            'amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => false, 'default' => 0],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => 'PENDING'],
            'payout_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'paid_at'      => ['type' => 'DATETIME', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => false],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('sale_id');
        $this->forge->addUniqueKey('day_key');
        $this->forge->addKey(['company_id', 'seller_id', 'status']);
        $this->forge->addKey(['seller_id', 'period_date']);
        $this->forge->addKey('payout_id');
        $this->forge->createTable('commissions', true);
        $this->db->query('
            ALTER TABLE commissions
            ADD CONSTRAINT fk_commissions_company
            FOREIGN KEY (company_id) REFERENCES companies (id) ON UPDATE CASCADE
        ');
        $this->db->query('
            ALTER TABLE commissions
            ADD CONSTRAINT fk_commissions_seller
            FOREIGN KEY (seller_id) REFERENCES users (id) ON UPDATE CASCADE
        ');
        $this->db->query('
            ALTER TABLE commissions
            ADD CONSTRAINT fk_commissions_sale
            FOREIGN KEY (sale_id) REFERENCES sales (id)
            ON DELETE SET NULL ON UPDATE CASCADE
        ');

        // ── 4. commission_payouts: pagos realizados a empleados ──
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'uuid'         => ['type' => 'CHAR', 'constraint' => 36, 'null' => false],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => false],
            'seller_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => false],
            'payment_mode' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false],
            'amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => false, 'default' => 0],
            'date_from'    => ['type' => 'DATE', 'null' => false],
            'date_to'      => ['type' => 'DATE', 'null' => false],
            'method'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => 'CASH'],
            'reference'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'notes'        => ['type' => 'TEXT', 'null' => true],
            'created_by'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => false],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('uuid');
        $this->forge->addKey(['company_id', 'seller_id']);
        $this->forge->addKey('created_by');
        $this->forge->createTable('commission_payouts', true);
        $this->db->query('
            ALTER TABLE commission_payouts
            ADD CONSTRAINT fk_commission_payouts_company
            FOREIGN KEY (company_id) REFERENCES companies (id) ON UPDATE CASCADE
        ');
        $this->db->query('
            ALTER TABLE commission_payouts
            ADD CONSTRAINT fk_commission_payouts_seller
            FOREIGN KEY (seller_id) REFERENCES users (id) ON UPDATE CASCADE
        ');
        $this->db->query('
            ALTER TABLE commission_payouts
            ADD CONSTRAINT fk_commission_payouts_creator
            FOREIGN KEY (created_by) REFERENCES users (id)
            ON DELETE SET NULL ON UPDATE CASCADE
        ');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE commission_payouts DROP FOREIGN KEY fk_commission_payouts_creator');
        $this->db->query('ALTER TABLE commission_payouts DROP FOREIGN KEY fk_commission_payouts_seller');
        $this->db->query('ALTER TABLE commission_payouts DROP FOREIGN KEY fk_commission_payouts_company');
        $this->forge->dropTable('commission_payouts');

        $this->db->query('ALTER TABLE commissions DROP FOREIGN KEY fk_commissions_sale');
        $this->db->query('ALTER TABLE commissions DROP FOREIGN KEY fk_commissions_seller');
        $this->db->query('ALTER TABLE commissions DROP FOREIGN KEY fk_commissions_company');
        $this->forge->dropTable('commissions');

        $this->db->query('ALTER TABLE commission_configs DROP FOREIGN KEY fk_commission_configs_user');
        $this->db->query('ALTER TABLE commission_configs DROP FOREIGN KEY fk_commission_configs_company');
        $this->forge->dropTable('commission_configs');

        $this->db->query('ALTER TABLE sales DROP FOREIGN KEY fk_sales_seller');
        $this->db->query('ALTER TABLE sales DROP INDEX idx_sales_seller');
        $this->forge->dropColumn('sales', 'seller_id');
    }
}
