<?php
/**
 * Run with:  php database/generate_seed_hash.php
 * Prints a fresh bcrypt hash for the demo password "Passw0rd!" so you can
 * paste it into database/seed.sql (replacing the placeholder hashes) before
 * importing on your own MySQL server.
 */
echo password_hash('Passw0rd!', PASSWORD_BCRYPT) . PHP_EOL;
