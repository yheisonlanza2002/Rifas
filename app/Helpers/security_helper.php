<?php

/**
 * Cifrado reversible de contraseñas (solo visible para SUPER_ADMIN).
 * Usa CI4 Encrypter con la APP_KEY de .env (AES-256-CTR).
 */

if (!function_exists('encrypt_password')) {
    /**
     * Devuelve la contraseña cifrada (base64) o null si falla.
     */
    function encrypt_password(string $plain): ?string
    {
        if ($plain === '') {
            return null;
        }

        try {
            return base64_encode(service('encrypter')->encrypt($plain));
        } catch (\Throwable $e) {
            log_message('error', 'encrypt_password: ' . $e->getMessage());

            return null;
        }
    }
}

if (!function_exists('decrypt_password')) {
    /**
     * Descifra una contraseña guardada. Devuelve null si no hay dato o falla.
     */
    function decrypt_password(?string $encrypted): ?string
    {
        if ($encrypted === null || $encrypted === '') {
            return null;
        }

        try {
            return service('encrypter')->decrypt(base64_decode($encrypted));
        } catch (\Throwable $e) {
            log_message('error', 'decrypt_password: ' . $e->getMessage());

            return null;
        }
    }
}
