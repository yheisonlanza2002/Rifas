<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run()
    {
        $db = \Config\Database::connect();

        if ($db->table('plans')->countAllResults() > 0) {
            return; // ya sembrado
        }

        $now = date('Y-m-d H:i:s');

        $plans = [
            [
                'code'          => 'BASIC',
                'name'          => 'Básico',
                'description'   => 'Para empezar a vender rifas con lo esencial.',
                'price_monthly' => '49000.00',
                'price_yearly'  => '490000.00',
                'limits'        => json_encode([
                    'raffles_active'     => 1,
                    'users'              => 2,
                    'tickets_per_raffle' => 1000,
                    'payment_gateways'   => 1,
                ]),
                'features'      => json_encode([
                    'custom_brand'  => false,
                    'custom_domain' => false,
                    'support_level' => 'EMAIL',
                    'reports_basic' => true,
                    'store_enabled' => true,
                ]),
                'sort_order'    => 1,
            ],
            [
                'code'          => 'NORMAL',
                'name'          => 'Normal',
                'description'   => 'Para rifas frecuentes con equipo pequeño.',
                'price_monthly' => '99000.00',
                'price_yearly'  => '990000.00',
                'limits'        => json_encode([
                    'raffles_active'     => 5,
                    'users'              => 5,
                    'tickets_per_raffle' => 5000,
                    'payment_gateways'   => 3,
                ]),
                'features'      => json_encode([
                    'custom_brand'  => true,
                    'custom_domain' => false,
                    'support_level' => 'PRIORITY',
                    'reports_basic' => true,
                    'store_enabled' => true,
                ]),
                'sort_order'    => 2,
            ],
            [
                'code'          => 'PREMIUM',
                'name'          => 'Premium',
                'description'   => 'Operación ilimitada con soporte dedicado.',
                'price_monthly' => '199000.00',
                'price_yearly'  => '1990000.00',
                'limits'        => json_encode([
                    'raffles_active'     => -1, // ilimitado
                    'users'              => -1,
                    'tickets_per_raffle' => -1,
                    'payment_gateways'   => -1,
                ]),
                'features'      => json_encode([
                    'custom_brand'  => true,
                    'custom_domain' => true,
                    'support_level' => 'DEDICATED',
                    'reports_basic' => true,
                    'store_enabled' => true,
                ]),
                'sort_order'    => 3,
            ],
        ];

        foreach ($plans as $plan) {
            $db->table('plans')->insert($plan + [
                'currency'   => 'COP',
                'status'     => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
