<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AlterPrizesAddAccumulation extends Migration
{
    public function up()
    {
        $this->forge->addColumn('prizes', [
            'accumulation_mode' => [
                'type'       => "ENUM('NONE','ACCUMULATIVE')",
                'null'       => false,
                'default'    => 'NONE',
                'after'      => 'recurrence_days',
            ],
            'current_value' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'null'       => true,
                'after'      => 'value',
            ],
            'pending_decision' => [
                'type'     => 'TINYINT',
                'constraint' => 1,
                'null'     => false,
                'default'  => 0,
                'after'    => 'accumulation_mode',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('prizes', ['accumulation_mode', 'current_value', 'pending_decision']);
    }
}
