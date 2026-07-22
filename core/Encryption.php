<?php

/**
 * Encryption
 *
 * Encrypts / decrypts sensitive column values (full names, national IDs,
 * phone numbers) before they are persisted, per the assignment requirement
 * that sensitive row data must be encrypted at rest.
 *
 * Method: AES-256-CBC via OpenSSL.
 *   - A random 16-byte IV is generated for every value that is encrypted
 *     (never reuse an IV with the same key).
 *   - The IV is stored alongside the ciphertext (base64(iv) . ':' . base64(ciphertext))
 *     so it is available for decryption without needing a second column.
 *   - The key itself is NOT stored in the database. It lives in an
 *     environment variable (FAMS_ENC_KEY) read by config/config.php, which
 *     keeps it out of source control and out of any database backup.
 *
 * Key management strategy (documented fully in docs/documentation.md §7):
 *   1. Generate with `openssl rand -base64 32`.
 *   2. Store in the hosting environment (AWS SSM Parameter Store /
 *      Secrets Manager, or an .env file that is git-ignored).
 *   3. Only the application server process can read it; database
 *      administrators who can query the tables directly still cannot read
 *      plaintext without this key.
 *   4. Key rotation: decrypt all affected columns with the old key and
 *      re-encrypt with the new key inside a maintenance transaction, then
 *      update the environment variable.
 *
 * OOP concepts demonstrated: encapsulation (the cipher/key details never
 * leak outside this class) and abstraction (callers only see encrypt()/decrypt()).
 */
class Encryption
{
    private static function key(): string
    {
        // Normalise the configured secret into a fixed 32-byte binary key.
        return hash('sha256', APP_ENCRYPTION_KEY, true);
    }

    public static function encrypt(?string $plaintext): ?string
    {
        if ($plaintext === null || $plaintext === '') {
            return null;
        }

        $ivLength = openssl_cipher_iv_length(APP_ENCRYPTION_CIPHER);
        $iv = openssl_random_pseudo_bytes($ivLength);

        $ciphertext = openssl_encrypt(
            $plaintext,
            APP_ENCRYPTION_CIPHER,
            self::key(),
            OPENSSL_RAW_DATA,
            $iv
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Encryption failed.');
        }

        return base64_encode($iv) . ':' . base64_encode($ciphertext);
    }

    public static function decrypt(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return null;
        }

        $parts = explode(':', $stored, 2);
        if (count($parts) !== 2) {
            return null; // not a value produced by this class
        }

        [$ivB64, $cipherB64] = $parts;
        $iv = base64_decode($ivB64);
        $ciphertext = base64_decode($cipherB64);

        $plaintext = openssl_decrypt(
            $ciphertext,
            APP_ENCRYPTION_CIPHER,
            self::key(),
            OPENSSL_RAW_DATA,
            $iv
        );

        return $plaintext === false ? null : $plaintext;
    }
}
