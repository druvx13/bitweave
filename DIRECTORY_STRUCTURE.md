# Directory Structure

This document provides an exhaustive inventory of the repository's file structure, detailing the purpose and responsibility of every directory and significant file.

## Root Directory

| File / Directory | Description |
| :--- | :--- |
| `public/` | **Web Root**. The only directory that should be exposed to the public internet. Contains the entry point and static assets. |
| `src/` | **Source Code**. Contains the core application logic and backend functionality. Should **not** be publicly accessible. |
| `tests/` | **Test Suite**. Contains automated tests to verify application integrity. |
| `views/` | **Templates**. Contains the HTML presentation logic. |
| `README.md` | **Primary Documentation**. The main entry point for understanding the project. |
| `LICENSE` | **Legal**. The software license agreement. |
| `NOTICE.md` | **Attributions**. Third-party software and asset notices. |
| `ARCHITECTURE.md` | **Design**. Technical architectural overview. |
| `SECURITY.md` | **Security**. detailed security model and cryptographic specifications. |
| `DATA_FLOW.md` | **Flows**. Diagrams illustrating data movement. |
| `CONFIGURATION.md` | **Config**. Environment and runtime configuration details. |
| `DEPLOYMENT.md` | **Ops**. Instructions for deploying to production. |
| `TROUBLESHOOTING.md` | **Support**. Common issues and resolutions. |
| `SECURITY_DISCLOSURE.md` | **Policy**. How to report security vulnerabilities. |
| `CHANGELOG.md` | **History**. Record of changes and releases. |
| `DOCUMENTATION_INDEX.md` | **Index**. Meta-document listing all documentation files. |

---

## `public/` (Web Root)

This directory serves as the document root for the web server.

| File | Type | Description |
| :--- | :--- | :--- |
| `index.php` | **Entry Point** | The bootstrapper for the application. Handles request routing, dependency loading, CSRF validation, and controller logic. |
| `app.js` | **JavaScript** | Client-side logic for UI interactions (clipboard copy, client-side file download, UI feedback). |
| `style.css` | **CSS** | Stylesheet for the application's visual theme. |

---

## `src/` (Application Logic)

This directory contains the business logic and cryptographic functions.

| File | Type | Description |
| :--- | :--- | :--- |
| `functions.php` | **Library** | The core library containing all cryptographic routines (`encrypt_text`, `decrypt_text`), data formatting (`bytesToBitweave`), and memory management utilities (`cleanup`). |

---

## `views/` (Presentation)

This directory contains the display logic.

| File | Type | Description |
| :--- | :--- | :--- |
| `main.view.php` | **Template** | The main HTML structure. It receives variables from `index.php` (like `$result`, `$error`, `$csrf_token`) and renders the user interface. |

---

## `tests/` (Quality Assurance)

This directory contains the verification suite.

| File | Type | Description |
| :--- | :--- | :--- |
| `tests.php` | **Script** | A procedural test script that verifies the encryption/decryption round-trip correctness. Executed via CLI. |
