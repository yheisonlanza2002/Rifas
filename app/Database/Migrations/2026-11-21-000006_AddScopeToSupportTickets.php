<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddScopeToSupportTickets extends Migration
{
    public function up()
    {
        $this->forge->addColumn('support_tickets', [
            'scope' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'TENANT',
                'null'       => false,
                'after'      => 'company_id',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('support_tickets', 'scope');
    }
}
