<?php declare(strict_types=1);

require_once __DIR__ . '/../src/functions.php';

function run_tests() {
    $password = 'a_strong_password_for_testing';
    $plaintext = 'this is a secret message';

    echo "Running encryption/decryption test...\n";

    $encrypted = encrypt_text($plaintext, $password);
    $decrypted = decrypt_text($encrypted, $password);

    if ($decrypted === $plaintext) {
        echo "SUCCESS: The decrypted text matches the original plaintext.\n";
    } else {
        echo "FAILURE: The decrypted text does not match the original plaintext.\n";
    }
}

run_tests();
