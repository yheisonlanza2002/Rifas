<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFolioToSubscriptions extends Migration
{
    public function up()
    {
        $this->forge->addColumn('subscriptions', [
            'folio' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'unique'     => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('subscriptions', 'folio');
    }
}
