<?php
// Usage: php scripts/migrate_passwords.php
// For an existing install: hashes any password still stored as plain text. Safe to run again.
// Back up the database first.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../config.php';
$db = $conn;

// A hash cut short by a narrow column could never be verified.
$column = $db->query("SHOW COLUMNS FROM users LIKE 'password'")->fetch_assoc();
if ($column['Type'] !== 'varchar(255)') {
    $db->query('ALTER TABLE users MODIFY password VARCHAR(255) NOT NULL');
}

$update = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
$count = 0;
$db->begin_transaction();
foreach ($db->query('SELECT id, password FROM users')->fetch_all(MYSQLI_ASSOC) as $user) {
    if (password_get_info($user['password'])['algo'] !== null) {
        continue;
    }
    $hash = password_hash($user['password'], PASSWORD_DEFAULT);
    $update->bind_param('si', $hash, $user['id']);
    $update->execute();
    $count++;
}
$db->commit();
echo "Hashed $count password(s).\n";
