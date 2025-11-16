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

// --- Crypto constants ---
const KEY_BYTES = SODIUM_CRYPTO_AEAD_AES256GCM_KEYBYTES;
const NONCE_BYTES = SODIUM_CRYPTO_AEAD_AES256GCM_NPUBBYTES;
const SALT_BYTES = SODIUM_CRYPTO_PWHASH_SALTBYTES;
const OPS_LIMIT = SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE;
const MEM_LIMIT = SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE;

// --- Utility functions ---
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
function cleanup(string &$secret): void {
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
function encrypt_text(string $plaintext, string $password): string {
    $salt = random_bytes(SALT_BYTES);
    $key = sodium_crypto_pwhash(
        KEY_BYTES,
        $password,
        $salt,
        OPS_LIMIT,
        MEM_LIMIT,
        SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13
    );
    cleanup($password);
    $nonce = random_bytes(NONCE_BYTES);
    $ciphertext = sodium_crypto_aead_aes256gcm_encrypt($plaintext, '', $nonce, $key);
    cleanup($key);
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
function decrypt_text(string $bytes, string $password): string {
    if (strlen($bytes) < SALT_BYTES + NONCE_BYTES + 1) {
        throw new Exception("Invalid data (too short)");
    }
    $salt = substr($bytes, 0, SALT_BYTES);
    $key = sodium_crypto_pwhash(
        KEY_BYTES,
        $password,
        $salt,
        OPS_LIMIT,
        MEM_LIMIT,
        SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13
    );
    cleanup($password);
    $nonce = substr($bytes, SALT_BYTES, NONCE_BYTES);
    $ciphertext = substr($bytes, SALT_BYTES + NONCE_BYTES);
    $plaintext = sodium_crypto_aead_aes256gcm_decrypt($ciphertext, '', $nonce, $key);
    cleanup($key);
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
function bytesToBitweave(string $bytes): string {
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
function bitweaveToBytes(string $bitweave): string {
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

/**
 * Converts a raw byte string into an octal format.
 *
 * Each byte is converted into a 3-digit octal representation,
 * with each group separated by a space.
 *
 * @param string $bytes The raw byte string to convert.
 * @return string The octal representation of the input string.
 */
function bytesToOctal(string $bytes): string {
    $octal = '';
    $len = strlen($bytes);
    for ($i = 0; $i < $len; $i++) {
        $octal .= str_pad(decoct(ord($bytes[$i])), 3, '0', STR_PAD_LEFT) . ' ';
    }
    return trim($octal);
}

/**
 * Converts an octal string back into a raw byte string.
 *
 * It removes all whitespace, validates the format, and then converts
 * each 3-digit group back into its corresponding byte.
 *
 * @param string $octal The octal string to convert.
 * @return string The raw byte string.
 * @throws Exception If the input string is not a valid octal format.
 */
function octalToBytes(string $octal): string {
    $clean = preg_replace('/\s+/', '', $octal);
    if (!preg_match('/^[0-7]*$/', $clean) || strlen($clean) % 3 !== 0) {
        throw new Exception("Invalid octal format");
    }
    $bytes = '';
    $len = strlen($clean);
    for ($i = 0; $i < $len; $i += 3) {
        $bytes .= chr(octdec(substr($clean, $i, 3)));
    }
    return $bytes;
}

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

            $encoding = $_POST['encoding'] ?? 'binary';
            $encrypted = encrypt_text($postedText, $password);

            if ($encoding === 'octal') {
                $result = bytesToOctal($encrypted);
            } else {
                $result = bytesToBitweave($encrypted);
            }

            $success = "Encoding successful.";
        } elseif ($action === 'decode') {
            if (trim($bitweave) === '') throw new Exception("Bitweave input cannot be empty.");
            if ($password === '') throw new Exception("Password is required.");

            // Autodetect format
            $cleaned_input = preg_replace('/\s+/', '', $bitweave);
            if (preg_match('/^[01]+$/', $cleaned_input)) {
                $bytes = bitweaveToBytes($bitweave);
            } elseif (preg_match('/^[0-7]+$/', $cleaned_input)) {
                $bytes = octalToBytes($bitweave);
            } else {
                throw new Exception("Invalid input format: not binary or octal.");
            }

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
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Spectral Bitweave Cipher — Client-download only</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.0/css/all.min.css" crossorigin="anonymous">
<style>
:root{--bg:#071022;--panel:#0f1724;--muted:#9fb0c8;--accent:#60a5fa;--success:#10b981;--danger:#ef4444;--mono:ui-monospace, SFMono-Regular, Menlo, Monaco, "Roboto Mono", monospace}
*{box-sizing:border-box}body{margin:0;font-family:Inter, system-ui, -apple-system, "Segoe UI", Roboto, Arial;background:linear-gradient(180deg,var(--bg),#041021);color:#e6eef8;padding:20px;display:flex;justify-content:center}
.container{width:100%;max-width:1000px}
header{display:flex;gap:12px;align-items:center;margin-bottom:10px}
.brand{background:linear-gradient(90deg,var(--accent),#7c3aed);color:#021026;padding:8px 12px;border-radius:10px;font-weight:700;display:inline-flex;gap:8px;align-items:center}
h1{font-size:1.2rem;margin:0}p.lead{color:var(--muted);margin:0}
main{background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));border:1px solid rgba(255,255,255,0.03);padding:16px;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.6)}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
@media (max-width:860px){.grid{grid-template-columns:1fr}}
label{display:block;font-size:.86rem;color:var(--muted);margin-bottom:6px}
textarea,input[type="password"],select{width:100%;padding:8px;background:#071428;border:1px solid rgba(255,255,255,0.03);border-radius:8px;color:inherit;font-family:var(--mono);font-size:.94rem;min-height:48px;resize:vertical;appearance:none;}
.actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
button.primary{background:linear-gradient(180deg,var(--accent),#3b82f6);color:#021026;border:none;padding:8px 12px;border-radius:8px;cursor:pointer;font-weight:600}
button.ghost{background:transparent;color:var(--muted);border:1px solid rgba(255,255,255,0.03);padding:8px 12px;border-radius:8px;cursor:pointer}
pre.result{background:#071127;border:1px solid rgba(255,255,255,0.03);padding:12px;border-radius:8px;font-family:var(--mono);white-space:pre-wrap;word-break:break-all;margin-top:8px;max-height:360px;overflow:auto}
.alert{padding:10px;border-radius:8px;margin-bottom:10px}
.alert.error{background:rgba(239,68,68,0.06);color:#fecaca;border-left:3px solid var(--danger)}
.alert.success{background:rgba(16,185,129,0.06);color:#bbf7d0;border-left:3px solid var(--success)}
.info{background:linear-gradient(90deg, rgba(96,165,250,0.04), rgba(124,58,237,0.02));padding:10px;border-radius:8px;color:var(--muted);font-size:.95rem}
footer{margin-top:12px;color:var(--muted);text-align:center;font-size:.9rem}
#toast{position:fixed;right:16px;bottom:16px;background:#021022;color:#bfe6ca;padding:10px 12px;border-radius:8px;display:none}
.visually-hidden{position:absolute!important;height:1px;width:1px;overflow:hidden;clip:rect(1px,1px,1px,1px);white-space:nowrap;border:0;padding:0;margin:-1px}
</style>
</head>
<body>
<div class="container">
    <header>
        <div class="brand" aria-hidden="true"><i class="fa-solid fa-lock"></i><span>SPECTRAL BITWEAVE</span></div>
        <div style="flex:1">
            <h1>Spectral Bitweave Cipher</h1>
            <p class="lead">Client-only downloads (UTF-8 BOM) • Argon2id + AES-256-GCM</p>
        </div>
    </header>

    <main>
        <?php if ($error): ?>
            <div class="alert error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert success" role="status"><?php echo htmlspecialchars($success, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
        <?php endif; ?>

        <div class="grid" role="region" aria-label="Encode and decode">
            <section>
                <h2 style="margin-top:0;font-size:1rem">Encode Text</h2>
                <form method="post" autocomplete="off" novalidate>
                    <input type="hidden" name="action" value="encode">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

                    <label for="text">Plaintext</label>
                    <textarea id="text" name="text" rows="6" placeholder="Enter text to encrypt..." required><?php echo htmlspecialchars($postedText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></textarea>

                    <label for="password">Password <small style="color:#9fb0c8">(min 12 chars)</small></label>
                    <input id="password" name="password" type="password" minlength="12" autocomplete="new-password" placeholder="Create a strong password" required>

                    <label for="confirm">Confirm password</label>
                    <input id="confirm" name="confirm" type="password" minlength="12" autocomplete="new-password" placeholder="Repeat password" required>

                    <label for="encoding">Encoding</label>
                    <select id="encoding" name="encoding">
                        <option value="binary" selected>Binary (0101s)</option>
                        <option value="octal">Octal (Base8)</option>
                    </select>

                    <div class="actions">
                        <button type="submit" class="primary"><i class="fa-solid fa-lock" aria-hidden="true"></i> Encode</button>
                        <button type="button" class="ghost" data-action="clear-encode"><i class="fa-solid fa-broom"></i> Clear</button>
                    </div>
                </form>
            </section>

            <section>
                <h2 style="margin-top:0;font-size:1rem">Decode Bitweave</h2>
                <form method="post" autocomplete="off" novalidate>
                    <input type="hidden" name="action" value="decode">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

                    <label for="bitweave">Bitweave (space-separated bytes)</label>
                    <textarea id="bitweave" name="bitweave" rows="8" placeholder="Paste your Spectral Bitweave here..."><?php echo htmlspecialchars($postedBitweave, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></textarea>

                    <label for="password_decode">Password</label>
                    <input id="password_decode" name="password" type="password" autocomplete="current-password" placeholder="Password" required>

                    <div class="actions">
                        <button type="submit" class="primary"><i class="fa-solid fa-unlock" aria-hidden="true"></i> Decode</button>
                        <button type="button" class="ghost" data-action="clear-decode"><i class="fa-solid fa-broom"></i> Clear</button>
                    </div>
                </form>
            </section>
        </div>

        <?php if ($result !== ''): ?>
            <div style="margin-top:12px">
                <label for="resultBox">Result</label>
                <pre id="resultBox" class="result" lang="und" aria-live="polite"><?php echo htmlspecialchars($result, ENT_SUBSTITUTE, 'UTF-8'); ?></pre>
                <div class="actions" style="margin-top:8px">
                    <button id="copyBtn" class="primary" type="button"><i class="fa-regular fa-copy" aria-hidden="true"></i> Copy Output</button>
                    <button id="downloadBtn" class="ghost" type="button"><i class="fa-solid fa-download" aria-hidden="true"></i> Download (client)</button>
                </div>
            </div>
        <?php endif; ?>

        <section style="margin-top:12px">
            <div class="info">
                <strong>Security notes:</strong>
                <ul style="margin:.5rem 0 0 1rem;padding:0">
                    <li>Argon2id for key derivation; AES-256-GCM for authenticated encryption.</li>
                    <li>Unique salt is embedded in output; keep your password safe — data is unrecoverable without it.</li>
                    <li>Passwords are cleared from memory where possible immediately after use.</li>
                    <li>Only client-side download is provided; no server-side file generation.</li>
                </ul>
            </div>
        </section>
    </main>

    <footer>
        <small>Spectral Bitweave Cipher • PHP 8.3+ • libsodium • UTF-8 BOM for safe cross-platform text files</small>
    </footer>
</div>

<div id="toast" role="status" aria-live="polite"></div>

<script>
(function(){
    function toast(msg, timeout=2600){
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.style.display = 'block';
        clearTimeout(t._dismiss);
        t._dismiss = setTimeout(()=> t.style.display = 'none', timeout);
    }

    document.querySelectorAll('[data-action="clear-encode"]').forEach(btn=>{
        btn.addEventListener('click', ()=> {
            document.getElementById('text').value = '';
            document.getElementById('password').value = '';
            document.getElementById('confirm').value = '';
            toast('Encode form cleared');
        });
    });
    document.querySelectorAll('[data-action="clear-decode"]').forEach(btn=>{
        btn.addEventListener('click', ()=> {
            document.getElementById('bitweave').value = '';
            document.getElementById('password_decode').value = '';
            toast('Decode form cleared');
        });
    });

    const copyBtn = document.getElementById('copyBtn');
    if (copyBtn) {
        copyBtn.addEventListener('click', async () => {
            const resultBox = document.getElementById('resultBox');
            if (!resultBox) return;
            const text = resultBox.innerText;
            try {
                await navigator.clipboard.writeText(text);
                toast('Copied to clipboard');
            } catch (e) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                toast('Copied (fallback)');
            }
        });
    }

    // Client-side download with binary BOM for maximum compatibility (Windows Notepad)
    const downloadBtn = document.getElementById('downloadBtn');
    if (downloadBtn) {
        downloadBtn.addEventListener('click', () => {
            const resultBox = document.getElementById('resultBox');
            if (!resultBox) return;
            const text = resultBox.innerText;
            // BOM bytes
            const bom = new Uint8Array([0xEF, 0xBB, 0xBF]);
            const encoder = new TextEncoder(); // UTF-8
            const encoded = encoder.encode(text);
            const blob = new Blob([bom, encoded], { type: 'text/plain;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'spectral-bitweave.txt';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            toast('Download started');
        });
    }

    // Simple front-end checks to reduce round-trips
    document.querySelectorAll('form').forEach(form=>{
        form.addEventListener('submit', (ev)=>{
            const csrf = form.querySelector('input[name="csrf_token"]');
            if (!csrf || !csrf.value) {
                ev.preventDefault();
                toast('Form token missing; reload page.');
                return;
            }
            const action = form.querySelector('input[name="action"]').value;
            if (action === 'encode') {
                const pw = form.querySelector('input[name="password"]');
                const confirm = form.querySelector('input[name="confirm"]');
                if (pw && pw.value.length > 0 && pw.value.length < 12) {
                    ev.preventDefault();
                    toast('Password must be at least 12 characters');
                    return;
                }
                if (pw && confirm && pw.value !== confirm.value) {
                    ev.preventDefault();
                    toast('Passwords do not match');
                    return;
                }
            }
        }, {capture:false});
    });

})();
</script>
</body>
</html>
