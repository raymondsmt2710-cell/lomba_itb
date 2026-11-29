<?php
/**
 * Generate a bcrypt hash for seeding coordinator passwords.
 * Usage: php generate_hash.php <password>
 */
$password = $argv[1] ?? 'flameguard123';
echo password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]) . "\n";
