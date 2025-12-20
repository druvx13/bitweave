# Data Flow

This document visualizes the movement of data through the Spectral Bitweave Cipher system, detailing the transformation of information from user input to encrypted output and back.

---

## 1. Encryption Flow (Encode)

**Goal**: Transform a plaintext string and a password into a secure, portable "Bitweave" string.

```ascii
[ User Input ]
    |
    | (Plaintext + Password)
    v
[ public/index.php ]
    |
    +-- 1. Validate CSRF Token
    +-- 2. Validate Password Complexity (min 12 chars)
    +-- 3. Confirm Passwords Match
    |
    v
[ src/functions.php ] -> encrypt_text()
    |
    +-- 1. Generate Random Salt (16 bytes)
    +-- 2. Derive Key (Argon2id)
    |       Input: Password + Salt
    |       Output: 32-byte Key
    |       Action: WIPE PASSWORD from memory
    |
    +-- 3. Generate Random Nonce (24 bytes)
    +-- 4. Encrypt (AES-256-GCM)
    |       Input: Plaintext + Nonce + Key
    |       Output: Ciphertext + Auth Tag
    |       Action: WIPE KEY from memory
    |
    +-- 5. Concatenate
    |       Result: [Salt] + [Nonce] + [Ciphertext]
    |
    v
[ src/functions.php ] -> bytesToBitweave()
    |
    +-- Convert each byte to 8-bit binary string (e.g., "01010101")
    +-- Join with spaces
    |
    v
[ views/main.view.php ]
    |
    +-- Display Result
    |
    v
[ User Action ]
    |
    +-- Copy to Clipboard
    +-- OR Download (app.js generates Blob with BOM)
```

---

## 2. Decryption Flow (Decode)

**Goal**: Transform a Bitweave string and a password back into the original plaintext.

```ascii
[ User Input ]
    |
    | (Bitweave String + Password)
    v
[ public/index.php ]
    |
    +-- 1. Validate CSRF Token
    +-- 2. Validate Inputs not empty
    |
    v
[ src/functions.php ] -> bitweaveToBytes()
    |
    +-- 1. Strip whitespace
    +-- 2. Validate binary format (0/1 only)
    +-- 3. Convert 8-bit chunks to raw bytes
    |
    v
[ src/functions.php ] -> decrypt_text()
    |
    +-- 1. Extract Salt (First 16 bytes)
    +-- 2. Derive Key (Argon2id)
    |       Input: Password + Salt
    |       Output: 32-byte Key
    |       Action: WIPE PASSWORD from memory
    |
    +-- 3. Extract Nonce (Next 24 bytes)
    +-- 4. Extract Ciphertext (Remaining bytes)
    +-- 5. Decrypt (AES-256-GCM)
    |       Input: Ciphertext + Nonce + Key
    |       Output: Plaintext (or failure)
    |       Action: WIPE KEY from memory
    |
    v
[ public/index.php ]
    |
    +-- Handle Success or Exception (Auth Failure)
    |
    v
[ views/main.view.php ]
    |
    +-- Display Plaintext
```

---

## 3. Client-Side Download Flow

**Goal**: Save the result to the user's local machine without server-side file creation.

```ascii
[ Browser (DOM) ]
    |
    | User clicks "Download"
    v
[ public/app.js ]
    |
    +-- 1. Read content from Result Box
    +-- 2. Create UTF-8 BOM (0xEF, 0xBB, 0xBF)
    +-- 3. Encode content to Uint8Array
    +-- 4. Create Blob([BOM, Content])
    +-- 5. Generate Object URL
    +-- 6. Create hidden <a> tag
    +-- 7. Programmatic click()
    |
    v
[ Browser ]
    |
    +-- Saves "spectral-bitweave.txt" to Downloads
```
