<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Datos de demostración para la empresa Demo (slug `demo`):
 * premios, boletas (disponibles/vendidas/reservadas), participantes y ventas PAID.
 *
 * Idempotente: no hace nada si la rifa DEMO-0001 ya tiene boletas.
 */
class DemoDataSeeder extends Seeder
{
    public function run()
    {
        $db = \Config\Database::connect();

        $company = $db->table('companies')->where('slug', 'demo')->get()->getRowArray();
        if (!$company) {
            return;
        }
        $companyId = (int) $company['id'];

        $raffle = $db->table('raffles')
            ->where('code', 'DEMO-0001')
            ->where('company_id', $companyId)
            ->get()
            ->getRowArray();
        if (!$raffle) {
            return;
        }
        $raffleId   = (int) $raffle['id'];
        $ticketQty  = (int) $raffle['ticket_quantity'];
        $ticketPrice = (float) $raffle['ticket_price'];

        // Guard idempotente
        if ($db->table('tickets')->where('raffle_id', $raffleId)->countAllResults() > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        // ── 1) Premios ─────────────────────────────────────────
        $prizes = [
            ['name' => 'Moto Yamaha FZ 150', 'description' => 'Moto nueva 0km.', 'position' => 1, 'value' => 8000000.00],
            ['name' => 'Viaje a Cartagena',  'description' => 'Pasajes + hotel 4 noches para 2.', 'position' => 2, 'value' => 4000000.00],
            ['name' => 'Celular Samsung A55', 'description' => 'Último modelo 256GB.', 'position' => 3, 'value' => 2500000.00],
        ];
        foreach ($prizes as $p) {
            $db->table('prizes')->insert([
                'uuid'        => $this->uuid(),
                'raffle_id'   => $raffleId,
                'prize_type'  => 'PRIZE',
                'name'        => $p['name'],
                'description' => $p['description'],
                'position'    => $p['position'],
                'quantity'    => 1,
                'value'       => $p['value'],
                'currency'    => 'COP',
                'status'      => 'ACTIVE',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        // ── 2) Boletas (todas AVAILABLE) + números ─────────────
        $ticketRows  = [];
        $numberRows  = [];
        for ($i = 1; $i <= $ticketQty; $i++) {
            $ticketRows[] = [
                'uuid'            => $this->uuid(),
                'company_id'      => $companyId,
                'raffle_id'       => $raffleId,
                'code'            => 'B-' . $raffleId . '-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'status'          => 'AVAILABLE',
                'price'           => $ticketPrice,
                'number_quantity' => 1,
                'bundle_quantity' => 1,
                'created_at'      => $now,
            ];
        }
        // insertBatch por lotes de 500 (una sola tanda aquí)
        foreach (array_chunk($ticketRows, 500) as $chunk) {
            $db->table('tickets')->insertBatch($chunk);
        }

        $tickets = $db->table('tickets')
            ->select('id')
            ->where('raffle_id', $raffleId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($tickets as $idx => $t) {
            $num = str_pad((string) $idx, 4, '0', STR_PAD_LEFT);
            $numberRows[] = [
                'uuid'           => $this->uuid(),
                'raffle_id'      => $raffleId,
                'ticket_id'      => (int) $t['id'],
                'number'         => $num,
                'display_number' => $num,
                'is_winner'      => 0,
                'created_at'     => $now,
            ];
        }
        foreach (array_chunk($numberRows, 500) as $chunk) {
            $db->table('ticket_numbers')->insertBatch($chunk);
        }

        // ── 3) Participantes ───────────────────────────────────
        $people = [
            ['document_number' => '1032456789', 'name' => 'Laura',   'last_name' => 'Gómez',     'email' => 'laura.gomez@email.com',   'phone' => '3101112233'],
            ['document_number' => '80123456',   'name' => 'Carlos',  'last_name' => 'Ramírez',   'email' => 'carlos.ramirez@email.com', 'phone' => '3112223344'],
            ['document_number' => '1098765432', 'name' => 'María',   'last_name' => 'Fernández', 'email' => 'maria.fernandez@email.com','phone' => '3123334455'],
            ['document_number' => '1023456780', 'name' => 'Andrés',  'last_name' => 'López',     'email' => 'andres.lopez@email.com',   'phone' => '3134445566'],
            ['document_number' => '1122334455', 'name' => 'Sofía',   'last_name' => 'Martínez',  'email' => 'sofia.martinez@email.com', 'phone' => '3145556677'],
            ['document_number' => '1055544433', 'name' => 'Jorge',   'last_name' => 'Castillo',  'email' => 'jorge.castillo@email.com', 'phone' => '3156667788'],
            ['document_number' => '1066677788', 'name' => 'Valentina','last_name' => 'Rojas',    'email' => 'valentina.rojas@email.com','phone' => '3167778899'],
            ['document_number' => '1077788899', 'name' => 'Diego',   'last_name' => 'Morales',   'email' => 'diego.morales@email.com',  'phone' => '3178889900'],
            ['document_number' => '1088899900', 'name' => 'Camila',  'last_name' => 'Vargas',    'email' => 'camila.vargas@email.com',  'phone' => '3189990011'],
            ['document_number' => '1099900011', 'name' => 'Felipe',  'last_name' => 'Herrera',   'email' => 'felipe.herrera@email.com', 'phone' => '3190001122'],
        ];

        $participantIds = [];
        foreach ($people as $p) {
            $exists = $db->table('participants')
                ->where('company_id', $companyId)
                ->where('document_number', $p['document_number'])
                ->countAllResults();
            if ($exists > 0) {
                continue;
            }
            $db->table('participants')->insert([
                'uuid'            => $this->uuid(),
                'company_id'      => $companyId,
                'document_type'   => 'CC',
                'document_number' => $p['document_number'],
                'name'            => $p['name'],
                'last_name'       => $p['last_name'],
                'email'           => $p['email'],
                'phone'           => $p['phone'],
                'source'          => 'WEB',
                'status'          => 'ACTIVE',
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $participantIds[] = (int) $db->insertID();
        }
        if (empty($participantIds)) {
            $participantIds = array_column(
                $db->table('participants')->where('company_id', $companyId)->get()->getResultArray(),
                'id'
            );
        }

        // ── 4) Ventas PAID + boletas SOLD (últimos 21 días) ────
        // ~120 boletas vendidas en ~25 ventas
        $allTicketIds = array_column($tickets, 'id');
        shuffle($allTicketIds);

        $offset    = 0;
        $saleNum   = 0;
        $chunkPlan = []; // cantidad de boletas por venta
        while (array_sum($chunkPlan) < 120) {
            $chunkPlan[] = random_int(2, 8);
        }
        // ajustar última venta para no pasarse de 120
        $totalPlan = array_sum($chunkPlan);
        if ($totalPlan > 120) {
            $last = array_pop($chunkPlan);
            $rest = 120 - (array_sum($chunkPlan));
            if ($rest > 0) {
                $chunkPlan[] = $rest;
            }
        }

        foreach ($chunkPlan as $qty) {
            if ($offset + $qty > count($allTicketIds)) {
                break;
            }
            $saleTicketIds = array_slice($allTicketIds, $offset, $qty);
            $offset += $qty;
            $saleNum++;

            $participantId = $participantIds[array_rand($participantIds)];
            $subtotal      = $qty * $ticketPrice;
            // fecha de venta: distribuida en los últimos 21 días
            $daysAgo  = random_int(0, 20);
            $soldAt   = date('Y-m-d H:i:s', strtotime("-{$daysAgo} days") + random_int(8 * 3600, 20 * 3600));
            $saleCode = 'V-' . date('ymd', strtotime($soldAt)) . '-' . strtoupper(bin2hex(random_bytes(3)));

            $db->table('sales')->insert([
                'uuid'              => $this->uuid(),
                'company_id'        => $companyId,
                'participant_id'    => $participantId,
                'sale_code'         => $saleCode,
                'status'            => 'PAID',
                'quantity'          => $qty,
                'subtotal'          => $subtotal,
                'discount'          => 0,
                'tax_amount'        => 0,
                'commission_amount' => 0,
                'total'             => $subtotal,
                'paid_amount'       => $subtotal,
                'pending_amount'    => 0,
                'currency'          => 'COP',
                'notes'             => 'Venta de demostración.',
                'terms_accepted'    => 1,
                'age_confirmed'     => 1,
                'sold_at'           => $soldAt,
                'created_at'        => $soldAt,
                'updated_at'        => $soldAt,
            ]);
            $saleId = (int) $db->insertID();

            $itemRows = [];
            foreach ($saleTicketIds as $tid) {
                $itemRows[] = [
                    'uuid'       => $this->uuid(),
                    'sale_id'    => $saleId,
                    'ticket_id'  => $tid,
                    'quantity'   => 1,
                    'unit_price' => $ticketPrice,
                    'discount'   => 0,
                    'tax_rate'   => 0,
                    'tax_amount' => 0,
                    'subtotal'   => $ticketPrice,
                    'created_at' => $soldAt,
                ];
            }
            $db->table('sale_items')->insertBatch($itemRows);

            $db->table('tickets')
                ->whereIn('id', $saleTicketIds)
                ->update([
                    'status'   => 'SOLD',
                    'sold_at'  => $soldAt,
                    'updated_at' => $soldAt,
                ]);
        }

        // ── 5) Algunas boletas RESERVADAS (expiración futura) ──
        $remaining = array_slice($allTicketIds, $offset, 5);
        if (!empty($remaining)) {
            $reservedAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));
            $db->table('tickets')
                ->whereIn('id', $remaining)
                ->update([
                    'status'                => 'RESERVED',
                    'reserved_at'           => date('Y-m-d H:i:s', strtotime('-10 minutes')),
                    'reservation_expires_at' => $reservedAt,
                    'updated_at'            => date('Y-m-d H:i:s'),
                ]);
        }
    }

    private function uuid(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0x8000, 0xbfff), mt_rand(0x1000, 0x3fff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}
