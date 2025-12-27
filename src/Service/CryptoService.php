<?php declare(strict_types=1);

namespace App\Service;

use Exception;
use Throwable;

class CryptoService
{
    // --- Crypto constants ---
    const KEY_BYTES = SODIUM_CRYPTO_AEAD_AES256GCM_KEYBYTES;
    const NONCE_BYTES = SODIUM_CRYPTO_AEAD_AES256GCM_NPUBBYTES;
    const SALT_BYTES = SODIUM_CRYPTO_PWHASH_SALTBYTES;
    const OPS_LIMIT = SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE;
    const MEM_LIMIT = SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE;

    /**
     * Securely wipes a string from memory.
     *
     * This function attempts to use `sodium_memzero` for a constant-time,
     * secure memory wipe. If `sodium_memzero` is unavailable or fails,
     * it falls back to overwriting the string with null bytes.
     *
     * @param string &$secret The string to be wiped. It is passed by reference.
     * @return void
     */
    public function cleanup(string &$secret): void {
        try {
            sodium_memzero($secret);
        } catch (Throwable $e) {
            $secret = str_repeat("\0", strlen($secret));
        }
    }

    /**
     * Encrypts a string using a password.
     *
     * Derives a key from the password and a random salt using Argon2id,
     * then encrypts the plaintext using AES-256-GCM with a random nonce.
     * The salt and nonce are prepended to the ciphertext.
     *
     * @param string $plaintext The plaintext to encrypt.
     * @param string $password  The password to use for encryption.
     * @return string The encrypted data, formatted as salt + nonce + ciphertext.
     */
    public function encrypt_text(string $plaintext, string $password): string {
        $salt = random_bytes(self::SALT_BYTES);
        $key = sodium_crypto_pwhash(
            self::KEY_BYTES,
            $password,
            $salt,
            self::OPS_LIMIT,
            self::MEM_LIMIT,
            SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13
        );
        $this->cleanup($password);
        $nonce = random_bytes(self::NONCE_BYTES);
        $ciphertext = sodium_crypto_aead_aes256gcm_encrypt($plaintext, '', $nonce, $key);
        $this->cleanup($key);
        return $salt . $nonce . $ciphertext;
    }

    /**
     * Decrypts a string using a password.
     *
     * Extracts the salt and nonce from the input bytes, derives the key using Argon2id,
     * and then decrypts the ciphertext using AES-256-GCM.
     *
     * @param string $bytes    The encrypted data, formatted as salt + nonce + ciphertext.
     * @param string $password The password to use for decryption.
     * @return string The decrypted plaintext.
     * @throws Exception If the data is malformed, or if decryption fails (e.g., wrong password).
     */
    public function decrypt_text(string $bytes, string $password): string {
        if (strlen($bytes) < self::SALT_BYTES + self::NONCE_BYTES + 1) {
            throw new Exception("Invalid data (too short)");
        }
        $salt = substr($bytes, 0, self::SALT_BYTES);
        $key = sodium_crypto_pwhash(
            self::KEY_BYTES,
            $password,
            $salt,
            self::OPS_LIMIT,
            self::MEM_LIMIT,
            SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13
        );
        $this->cleanup($password);
        $nonce = substr($bytes, self::SALT_BYTES, self::NONCE_BYTES);
        $ciphertext = substr($bytes, self::SALT_BYTES + self::NONCE_BYTES);
        $plaintext = sodium_crypto_aead_aes256gcm_decrypt($ciphertext, '', $nonce, $key);
        $this->cleanup($key);
        if ($plaintext === false) {
            throw new Exception("Authentication failed or incorrect password");
        }
        return $plaintext;
    }

    /**
     * Converts a raw byte string into a "bitweave" format.
     *
     * The bitweave format is a human-readable string of binary representations
     * of each byte, with each 8-bit group separated by a space.
     *
     * @param string $bytes The raw byte string to convert.
     * @return string The bitweave representation of the input string.
     */
    public function bytesToBitweave(string $bytes): string {
        $bits = '';
        $len = strlen($bytes);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($bytes[$i])), 8, '0', STR_PAD_LEFT);
        }
        return implode(' ', str_split($bits, 8));
    }

    /**
     * Converts a "bitweave" string back into a raw byte string.
     *
     * It removes all whitespace, validates the format, and then converts
     * each 8-bit group back into its corresponding byte.
     *
     * @param string $bitweave The bitweave string to convert.
     * @return string The raw byte string.
     * @throws Exception If the input string is not a valid bitweave format.
     */
    public function bitweaveToBytes(string $bitweave): string {
        $clean = preg_replace('/\s+/', '', $bitweave);
        if (!preg_match('/^[01]*$/', $clean) || strlen($clean) % 8 !== 0) {
            throw new Exception("Invalid bitweave format");
        }
        $bytes = '';
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i += 8) {
            $bytes .= chr(bindec(substr($clean, $i, 8)));
        }
        return $bytes;
    }
}
