# Configuration & Requirements

This document details the environment and runtime configuration required to operate the Spectral Bitweave Cipher.

## System Requirements

The application runs on a minimal PHP stack.

| Component | Requirement | Criticality |
| :--- | :--- | :--- |
| **PHP Version** | **8.3.0** or higher | **MANDATORY** |
| **Extension** | `ext-sodium` | **MANDATORY** |
| **Extension** | `ext-session` | **MANDATORY** |
| **Extension** | `ext-mbstring` | **MANDATORY** |
| **Extension** | `ext-openssl` | Recommended (for CSPRNG fallback) |

## Environment Variables

The application is "Zero-Config" by design. It does **not** use `.env` files or database connection strings.

However, the hosting environment must provide standard PHP configuration.

### php.ini Settings

| Setting | Recommended Value | Reason |
| :--- | :--- | :--- |
| `session.cookie_httponly` | `1` | Prevents JS access to session cookies (XSS mitigation). |
| `session.cookie_secure` | `1` | Ensures cookies are only sent over HTTPS. |
| `session.use_strict_mode` | `1` | Prevents session fixation attacks. |
| `memory_limit` | `128M` | Sufficient for standard text operations. |
| `max_execution_time` | `30` | Standard timeout. Argon2id is fast enough for interactive use. |

## Application Constants

The following constants are defined in `src/functions.php` and map directly to `libsodium` defaults. These should not be changed unless you possess deep cryptographic expertise and understand the compatibility implications.

| Constant | Value (Derived) | Description |
| :--- | :--- | :--- |
| `KEY_BYTES` | 32 | Length of the encryption key. |
| `NONCE_BYTES` | 24 | Length of the unique nonce. |
| `SALT_BYTES` | 16 | Length of the password salt. |
| `OPS_LIMIT` | `INTERACTIVE` | CPU cost for password hashing. |
| `MEM_LIMIT` | `INTERACTIVE` | RAM cost for password hashing. |

## Runtime Configuration

There are no runtime toggles. All behavior is deterministic and stateless.
