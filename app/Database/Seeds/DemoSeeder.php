<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Empresa "Demo" para el modo demostración público de la landing.
 * Usuario: demo@rifas.com / demo123 (ADMIN)
 * Se protege: en estas rutas el filtro AuthFilter bloquea /eliminar.
 */
class DemoSeeder extends Seeder
{
    public function run()
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        // 1) Empresa Demo
        $exists = $db->table('companies')->where('slug', 'demo')->countAllResults();
        if ($exists === 0) {
            $db->table('companies')->insert([
                'uuid'            => $this->generateUuid(),
                'name'            => 'Demo',
                'slug'            => 'demo',
                'legal_name'      => 'Demo S.A.S.',
                'document_type'   => 'NIT',
                'document_number' => '900999999-9',
                'email'           => 'demo@rifas.com',
                'phone'           => '3009999999',
                'address'         => 'Calle Demo # 00-00',
                'city'            => 'Bogotá',
                'department'      => 'Cundinamarca',
                'country'         => 'Colombia',
                'settings'        => json_encode(['timezone' => 'America/Bogota', 'locale' => 'es_CO']),
                'status'          => 'ACTIVE',
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }
        $companyId = $db->table('companies')->where('slug', 'demo')->get()->getRow('id');

        // 2) Usuario demo
        $userExists = $db->table('users')->where('email', 'demo@rifas.com')->countAllResults();
        if ($userExists === 0) {
            $db->table('users')->insert([
                'uuid'          => $this->generateUuid(),
                'company_id'    => $companyId,
                'name'          => 'Usuario',
                'last_name'     => 'Demo',
                'email'         => 'demo@rifas.com',
                'phone'         => '3009999999',
                'password_hash' => password_hash('demo123', PASSWORD_DEFAULT),
                'password_encrypted' => encrypt_password('demo123'),
                'timezone'      => 'America/Bogota',
                'locale'        => 'es_CO',
                'status'        => 'ACTIVE',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $userId = $db->insertID();

            $roleId = $db->table('roles')->where('name', 'ADMIN')->get()->getRow('id');
            if ($roleId) {
                $db->table('user_roles')->insert([
                    'user_id'    => $userId,
                    'role_id'    => $roleId,
                    'created_at' => $now,
                ]);
            }
        }

        // 3) Suscripción NORMAL activa (para que la demo no tenga límites)
        $subExists = $db->table('subscriptions')->where('company_id', $companyId)->countAllResults();
        if ($subExists === 0) {
            $planId = $db->table('plans')->where('code', 'NORMAL')->get()->getRow('id');
            if ($planId) {
                $db->table('subscriptions')->insert([
                    'uuid'          => $this->generateUuid(),
                    'company_id'    => $companyId,
                    'plan_id'       => $planId,
                    'billing_cycle' => 'MONTHLY',
                    'status'        => 'ACTIVE',
                    'amount'        => 99000.00,
                    'currency'      => 'COP',
                    'starts_at'     => $now,
                    'ends_at'       => date('Y-m-d H:i:s', strtotime('+1 year')),
                    'approved_at'   => $now,
                    'notes'         => 'Suscripción de demostración.',
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }

        // 4) 2 rifas de ejemplo (una ACTIVE, una DRAFT)
        $raffleExists = $db->table('raffles')->where('company_id', $companyId)->countAllResults();
        if ($raffleExists === 0) {
            $raffles = [
                [
                    'name'   => 'Rifa Demo Semanal',
                    'code'   => 'DEMO-0001',
                    'status' => 'ACTIVE',
                    'qty'    => 500,
                    'price'  => 10000.00,
                    'desc'   => 'Rifa semanal de demostración con 500 boletas.',
                ],
                [
                    'name'   => 'Rifa Demo Mensual',
                    'code'   => 'DEMO-0002',
                    'status' => 'DRAFT',
                    'qty'    => 1000,
                    'price'  => 15000.00,
                    'desc'   => 'Rifa mensual de demostración con 1000 boletas.',
                ],
            ];

            foreach ($raffles as $r) {
                $db->table('raffles')->insert([
                    'uuid'                   => $this->generateUuid(),
                    'company_id'             => $companyId,
                    'name'                   => $r['name'],
                    'description'            => $r['desc'],
                    'code'                   => $r['code'],
                    'status'                 => $r['status'],
                    'ticket_quantity'        => $r['qty'],
                    'numbers_per_ticket'     => 1,
                    'number_start'           => '0000',
                    'number_end'             => str_pad((string) ($r['qty'] - 1), 4, '0', STR_PAD_LEFT),
                    'number_length'          => 4,
                    'number_assignment_mode' => 'SEQUENTIAL',
                    'number_selection_mode'  => 'BOTH',
                    'ticket_price'           => $r['price'],
                    'currency'               => 'COP',
                    'commission_rate'        => 0.00,
                    'reservation_minutes'    => 15,
                    'terms_conditions'       => 'Términos de la rifa demo.',
                    'banner_image'           => null,
                    'gallery'                => null,
                    'settings'               => null,
                    'start_at'               => $now,
                    'end_at'                 => null,
                    'created_at'             => $now,
                    'updated_at'             => $now,
                ]);
            }
        }
    }

    private function generateUuid(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0x8000, 0xbfff), mt_rand(0x8000, 0xbfff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}
