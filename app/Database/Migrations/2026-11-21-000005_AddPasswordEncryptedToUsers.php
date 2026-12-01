<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPasswordEncryptedToUsers extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'password_encrypted' => [
                'type'       => 'TEXT',
                'null'       => true,
                'after'      => 'password_hash',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'password_encrypted');
    }
}
