<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Backfill de password_encrypted para los usuarios conocidos.
 * Solo se ejecuta una vez tras la migración 000005.
 */
class BackfillPasswordEncryptedSeeder extends Seeder
{
    public function run()
    {
        $paths = [
            'admin@rifas.com'          => 'admin123',
            'adminprueba@empresa.com'  => 'prueba123',
            'demo@rifas.com'           => 'demo123',
            'ana@landingtest.com'      => 'secreto123',
        ];

        foreach ($paths as $email => $plain) {
            $enc = encrypt_password($plain);
            if ($enc === null) {
                echo "FAIL encrypt: $email\n";
                continue;
            }
            $this->db->table('users')->where('email', $email)->update([
                'password_encrypted' => $enc,
            ]);
            echo "OK: $email\n";
        }
    }
}
