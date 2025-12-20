# Troubleshooting Guide

This document addresses common issues encountered when running or deploying the Spectral Bitweave Cipher.

## Common Errors

### 1. "ERROR: Requires PHP 8.3 or higher"
**Symptom**: The page displays a white screen with this error message.
**Cause**: The server is running an older version of PHP (e.g., 7.4, 8.0, 8.1, 8.2).
**Resolution**: Upgrade PHP to 8.3+.
- **Ubuntu/Debian**:
  ```bash
  sudo add-apt-repository ppa:ondrej/php
  sudo apt update
  sudo apt install php8.3 php8.3-cli php8.3-fpm
  ```

### 2. "ERROR: PHP extension 'sodium' is required"
**Symptom**: The page displays an error about the sodium extension.
**Cause**: The `libsodium` extension is not installed or not enabled in `php.ini`.
**Resolution**: Install and enable the extension.
- **Ubuntu/Debian**:
  ```bash
  sudo apt install php8.3-common
  # or explicitly
  sudo apt install php8.3-sodium
  ```
- **Verify**: Run `php -m | grep sodium` to confirm.

### 3. "Invalid form submission (CSRF token mismatch)"
**Symptom**: When clicking Encode or Decode, the operation fails with this message.
**Cause**:
- The session has expired.
- Cookies are blocked by the browser.
- You have multiple tabs open and the session state is de-synchronized.
**Resolution**: Refresh the page. Ensure cookies are enabled.

### 4. "Password must be at least 12 characters"
**Symptom**: Form validation fails.
**Cause**: Security policy enforcement.
**Resolution**: Use a longer passphrase. This is hardcoded for security and cannot be bypassed.

### 5. Client-Side Download Does Not Work
**Symptom**: Clicking "Download (client)" does nothing.
**Cause**: JavaScript is disabled or blocked.
**Resolution**: Enable JavaScript. Check the browser console (F12) for errors.

## Debugging

To debug server-side issues, check your web server's error log:
- **Nginx**: `/var/log/nginx/error.log`
- **Apache**: `/var/log/apache2/error.log`

Since the application does not log sensitive data, you will mostly see PHP runtime errors if configuration is incorrect.
