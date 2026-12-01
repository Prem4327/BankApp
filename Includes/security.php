<?php
// includes/security.php - staff password hashing (no HTML output here)
//
// Stored format:  pbkdf2_sha256$<iterations>$<salt>$<hash>
// The Java desktop app (java/BankCore.java) verifies the same format,
// so one staff password works in both the web portal and the desktop app.

const PBKDF2_ALGO       = 'sha256';
const PBKDF2_ITERATIONS = 120000;

/** Create a storable hash for a new or changed staff password. */
function hash_staff_password(string $password): string
{
    $salt = bin2hex(random_bytes(16));
    $hash = bin2hex(hash_pbkdf2(PBKDF2_ALGO, $password, $salt, PBKDF2_ITERATIONS, 32, true));

    return 'pbkdf2_sha256$' . PBKDF2_ITERATIONS . '$' . $salt . '$' . $hash;
}

/** Check a typed password against the stored hash. */
function verify_staff_password(string $password, string $stored): bool
{
    // Accounts created earlier with password_hash() (bcrypt) keep working on the web
    if (str_starts_with($stored, '$2y$')) {
        return password_verify($password, $stored);
    }

    $parts = explode('$', $stored);
    if (count($parts) !== 4 || $parts[0] !== 'pbkdf2_sha256') {
        return false;
    }

    [, $iterations, $salt, $expected] = $parts;
    $actual = bin2hex(hash_pbkdf2(PBKDF2_ALGO, $password, $salt, (int) $iterations, 32, true));

    return hash_equals($expected, $actual);
}
