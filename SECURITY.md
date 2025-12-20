# Security Model & Specifications

**Spectral Bitweave Cipher** is designed with a "paranoi-first" approach to security. This document outlines the cryptographic primitives, security measures, and the threat model of the application.

---

## Cryptographic Primitives

The application relies exclusively on the **libsodium** library (via the PHP `sodium` extension) for all cryptographic operations. No custom crypto is implemented.

| Component | Primitive | Parameters |
| :--- | :--- | :--- |
| **Encryption** | AES-256-GCM | Authenticated Encryption with Associated Data (AEAD). |
| **Key Derivation** | Argon2id | Memory-hard password hashing. |
| **Randomness** | `random_bytes` / `sodium` | CSPRNG (Cryptographically Secure Pseudo-Random Number Generator). |
| **Memory Wipe** | `sodium_memzero` | Zeroing out sensitive memory buffers. |

---

## Implementation Details

### 1. Key Derivation Function (KDF)
To prevent brute-force attacks and rainbow table attacks, user passwords are never used directly as encryption keys.

- **Algorithm**: Argon2id (`SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13`)
- **Ops Limit**: `SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE` (Balanced for real-time user interaction)
- **Mem Limit**: `SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE`
- **Salt**: 16 bytes (`SODIUM_CRYPTO_PWHASH_SALTBYTES`), randomly generated per encryption.

### 2. Encryption
- **Algorithm**: `sodium_crypto_aead_aes256gcm`
- **Key Size**: 32 bytes (Derived via KDF)
- **Nonce**: 24 bytes (`SODIUM_CRYPTO_AEAD_AES256GCM_NPUBBYTES`), randomly generated per encryption.
- **Authentication**: GCM mode provides implicit integrity checks. If data is tampered with, decryption fails.

### 3. Payload Structure
The resulting binary string is structured as follows:
```
[ 16 bytes Salt ] || [ 24 bytes Nonce ] || [ N bytes Ciphertext + Auth Tag ]
```

---

## Threat Model & Mitigations

### 1. Server Compromise
- **Risk**: Attacker gains access to the running server.
- **Mitigation**:
    - **No Storage**: The server stores **zero** encrypted data or keys on disk.
    - **Memory Wiping**: Keys and passwords are wiped from RAM using `cleanup()` immediately after use.
    - **Ephemeral State**: Compromise only reveals data currently being processed in that exact millisecond.

### 2. Network Interception (Man-in-the-Middle)
- **Risk**: Attacker intercepts traffic between user and server.
- **Mitigation**:
    - **HTTPS Enforcement**: Production deployments **must** run over HTTPS.
    - The application logic does not enforce HTTPS itself but assumes a secure transport layer.

### 3. Cross-Site Request Forgery (CSRF)
- **Risk**: Malicious site tricks a user into encrypting/decrypting data.
- **Mitigation**:
    - **Synchronizer Token Pattern**: A unique `csrf_token` is generated per session and validated on every POST request.

### 4. Cross-Site Scripting (XSS)
- **Risk**: Attacker injects scripts to steal decrypted data.
- **Mitigation**:
    - **Output Encoding**: All user input echoed back to the DOM is escaped using `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
    - **Content Security Policy (CSP)**: Recommended for production (see `DEPLOYMENT.md`).

---

## Known Limitations

- **Browser Trust**: The user must trust the browser not to have malicious extensions installed that could read the DOM.
- **Transport Security**: The application does not encrypt data *in the browser* before sending. It relies on TLS (HTTPS) for transport security.
- **Availability**: If the server is offline, decryption is impossible (unless the user has the source code locally).
