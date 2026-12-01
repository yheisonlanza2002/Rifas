<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AlterCompaniesAddSubdomain extends Migration
{
    public function up()
    {
        $this->forge->addColumn('companies', [
            'subdomain' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
                'null'       => true,
                'unique'     => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('companies', 'subdomain');
    }
}
