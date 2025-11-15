# Spectral Bitweave Cipher

Spectral Bitweave Cipher is a PHP application for secure text encryption and decryption. It provides a clean, modern web interface for encrypting plaintext into a unique "bitweave" format and decrypting it back, using strong, modern cryptography.

The application is designed with security and simplicity in mind, requiring no database or complex setup. All operations are performed in memory, and the results can be downloaded directly from the client's browser, ensuring no sensitive data is stored on the server.

## Features

- **Strong Cryptography**: Uses `libsodium` for all cryptographic operations, employing Argon2id for key derivation and AES-256-GCM for authenticated encryption.
- **Separation of Concerns**: The application is structured to separate business logic, presentation, and public assets.
- **Secure Memory Handling**: Passwords and encryption keys are securely wiped from memory after use.
- **CSRF Protection**: All form submissions are protected against Cross-Site Request Forgery attacks.
- **Client-Side Downloads**: Encrypted or decrypted text can be downloaded as a `.txt` file directly from the browser, with a UTF-8 BOM for maximum compatibility.
- **Human-Readable Ciphertext**: The unique "bitweave" format displays the encrypted bytes as space-separated binary strings, making it easy to copy and paste.

## Directory Structure

The application follows a standard directory structure to separate concerns:

- `public/`: The web server's document root. Contains the main `index.php`, CSS, and JavaScript files.
- `src/`: Contains the core PHP application logic, including cryptographic functions.
- `views/`: Contains the HTML templates.
- `tests/`: Contains the test suite.

## Requirements

To run this application, your server must meet the following requirements:

- **PHP 8.3** or higher.
- The **`sodium`** PHP extension must be enabled.
- PHP sessions must be enabled.

## Installation

1. Clone the repository to your server.
2. Configure your web server (e.g., Apache, Nginx) to use the `public/` directory as the document root.
3. Ensure your web server is configured to run PHP and meets the requirements listed above.
4. That's it! There are no dependencies to install or configuration files to edit.

## Usage

Navigate to the application's URL in your web browser to access the application.

### How to Encrypt Text

1.  In the **Encode Text** section, enter the plaintext you wish to encrypt.
2.  Create a strong password (minimum 12 characters) and enter it in the "Password" field.
3.  Confirm the password in the next field.
4.  Click the **Encode** button.
5.  The encrypted result will appear in the "Result" box below, in the bitweave format.

### How to Decrypt Bitweave

1.  In the **Decode Bitweave** section, paste the bitweave string you wish to decrypt.
2.  Enter the correct password that was used to encrypt the data.
3.  Click the **Decode** button.
4.  The original plaintext will appear in the "Result" box.

### Handling the Result

Once a result is generated, you can:
-   Click the **Copy Output** button to copy the text to your clipboard.
-   Click the **Download (client)** button to save the text as a file named `spectral-bitweave.txt`.

## Testing

To run the test suite, execute the following command from the project's root directory:

```bash
php tests/tests.php
```

## Security Notes

-   The security of the encrypted data relies entirely on the strength of the password. A lost password means the data is unrecoverable.
-   The application embeds a unique salt within the encrypted output, so you do not need to store it separately.
-   This tool is designed for manual encryption and decryption of text snippets and is not intended for automated or high-volume cryptographic operations.
