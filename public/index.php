<?php declare(strict_types=1);
/*
 * spectral-bitweave.php
 * Single-file: frontend + backend (client-side download only)
 *
 * Requirements: PHP 8.3+, ext-sodium, sessions enabled.
 *
 * Usage: place on server and open in browser. After encoding/decoding,
 * you can download the result client-side (with UTF-8 BOM).
 */

session_start();

// --- Environment checks (plain-text early exit) ---
if (version_compare(PHP_VERSION, '8.3.0', '<')) {
    http_response_code(500);
    echo 'ERROR: Requires PHP 8.3 or higher. You have ' . htmlspecialchars(PHP_VERSION);
    exit;
}
if (!extension_loaded('sodium')) {
    http_response_code(500);
    echo "ERROR: PHP extension 'sodium' is required. Enable it in php.ini";
    exit;
}
if (!function_exists('sodium_crypto_aead_aes256gcm_is_available') || !sodium_crypto_aead_aes256gcm_is_available()) {
    http_response_code(500);
    echo "ERROR: AES-256-GCM support not available in this PHP build's libsodium.";
    exit;
}

require_once __DIR__ . '/../src/functions.php';

// --- CSRF token ---
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// --- Request handling (encode/decode) ---
$error = '';
$success = '';
$result = '';
$postedText = '';
$postedBitweave = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedText = $_POST['text'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $bitweave = $_POST['bitweave'] ?? '';
    $postedBitweave = $bitweave;
    $incomingCsrf = $_POST['csrf_token'] ?? '';

    try {
        if (!hash_equals($csrf_token, (string)$incomingCsrf)) {
            throw new Exception("Invalid form submission (CSRF token mismatch).");
        }

        if ($action === 'encode') {
            if (trim($postedText) === '') throw new Exception("Text cannot be empty.");
            if (mb_strlen($password, '8bit') < 12) throw new Exception("Password must be at least 12 characters.");
            if (!hash_equals($password, $confirm)) throw new Exception("Passwords do not match.");
            $encrypted = encrypt_text($postedText, $password);
            $result = bytesToBitweave($encrypted);
            $success = "Encoding successful.";
        } elseif ($action === 'decode') {
            if (trim($bitweave) === '') throw new Exception("Bitweave input cannot be empty.");
            if ($password === '') throw new Exception("Password is required.");
            $bytes = bitweaveToBytes($bitweave);
            $result = decrypt_text($bytes, $password);
            $success = "Decoding successful.";
        } else {
            throw new Exception("Unknown action.");
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }

    // wipe passwords
    if (isset($password)) cleanup($password);
    if (isset($confirm)) cleanup($confirm);
    unset($_POST['password'], $_POST['confirm']);
}
require_once __DIR__ . '/../views/main.view.php';
