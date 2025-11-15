<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Spectral Bitweave Cipher — Client-download only</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.0/css/all.min.css" crossorigin="anonymous">
<link rel="stylesheet" href="style.css">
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

<script src="app.js"></script>
</body>
</html>
