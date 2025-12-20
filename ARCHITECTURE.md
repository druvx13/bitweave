# System Architecture

## Overview

**Spectral Bitweave Cipher** is a lightweight, high-security web application designed for ephemeral text encryption. It follows a **Server-Side Rendered (SSR)** architecture with **Single Page Application (SPA)** characteristics for user interaction.

The system is designed with a "zero-persistence" philosophy:
- **No Database**: State is transient.
- **No File Storage**: Data exists only in RAM during the request lifecycle.
- **Client-Side Persistence**: The user is responsible for saving the output (via copy or download).

---

## Architectural Patterns

### 1. Model-View-Controller (MVC) - Lightweight Implementation
Although implemented in a procedural style, the application follows MVC principles:
- **Model**: Encapsulated in `src/functions.php` (Business logic, Crypto).
- **View**: `views/main.view.php` (Presentation).
- **Controller**: `public/index.php` (Request handling, Validation, Orchestration).

### 2. Zero-Trust Memory Management
The architecture prioritizes the immediate destruction of sensitive data.
- **Immediate Wipe**: Passwords and keys are wiped from memory using `sodium_memzero` (or a fallback) immediately after use.
- **Ephemeral Sessions**: Sessions are used strictly for CSRF protection, not for storing user data.

---

## Component Diagram

```ascii
[ User Browser ]
      |
      | HTTP POST (HTTPS required in prod)
      v
[ Web Server (Nginx/Apache) ]
      |
      v
[ public/index.php ] ---------------------> [ Session Store (CSRF Token) ]
      |
      | Validates Input
      | Checks Environment (Sodium, PHP ver)
      |
      v
[ src/functions.php ]
      |
      | 1. Argon2id (Key Derivation)
      | 2. AES-256-GCM (Encryption/Decryption)
      | 3. Bitweave Encoding/Decoding
      |
      v
[ Memory ] <--- (Wipe Secrets)
      |
      v
[ views/main.view.php ]
      |
      | Renders HTML with Result
      |
      v
[ User Browser ]
      |
      +--- [ Client-Side Download (JS) ]
      +--- [ Clipboard Copy (JS) ]
```

---

## Core Subsystems

### 1. The Controller (`public/index.php`)
- **Responsibility**: Gatekeeper.
- **Actions**:
  - Verifies PHP version and extensions (`sodium`).
  - Initializes the session.
  - Generates/Validates CSRF tokens.
  - Routes requests (`encode` vs `decode`).
  - Catches exceptions and prepares error messages.
  - Loads the View.

### 2. The Cryptographic Core (`src/functions.php`)
- **Responsibility**: Security and Logic.
- **Key Functions**:
  - `encrypt_text($text, $password)`: Returns `Salt + Nonce + Ciphertext`.
  - `decrypt_text($bytes, $password)`: Validates and returns plaintext.
  - `bytesToBitweave($bytes)`: Converts binary to space-separated binary strings.
  - `cleanup(&$secret)`: Securely zeroes out memory.

### 3. The Frontend (`views/main.view.php`, `public/app.js`)
- **Responsibility**: User Interface.
- **Features**:
  - Reactive-like feedback (Toast notifications).
  - Client-side file generation (Blob/URL.createObjectURL).
  - UTF-8 BOM injection for Windows compatibility.
  - CSS variables for theming.

---

## Design Decisions & Trade-offs

| Decision | Rationale | Trade-off |
| :--- | :--- | :--- |
| **No Database** | Eliminates data breach risks for stored data. | Users must manage their own storage of encrypted data. |
| **Bitweave Format** | Visual verification of data integrity; easy copy-paste. | Larger payload size (8 characters per byte + spaces). |
| **Client-Side Download** | Server never writes sensitive files to disk. | Requires JavaScript; slightly more complex frontend logic. |
| **Session for CSRF** | Standard, reliable protection against Cross-Site Request Forgery. | Requires session storage mechanism on the server. |
| **Argon2id** | State-of-the-art memory-hard password hashing. | Higher server CPU/Memory cost per request. |
