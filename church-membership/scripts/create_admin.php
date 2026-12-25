<?php
// Usage: php scripts/create_admin.php <username>
// Creates the first administrator. The password is read from the terminal, not the command line.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../config.php';

$username = trim($argv[1] ?? '');
if ($username === '') {
    fwrite(STDERR, "Usage: php scripts/create_admin.php <username>\n");
    exit(1);
}

$hidden = stream_isatty(STDIN) && DIRECTORY_SEPARATOR === '/';
echo 'Password (8 characters or more): ';
if ($hidden) {
    shell_exec('stty -echo');
}
$password = rtrim((string) fgets(STDIN), "\r\n");
if ($hidden) {
    shell_exec('stty echo');
}
echo "\n";

if (strlen($password) < 8) {
    fwrite(STDERR, "Password is too short.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($conn, "INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, 'superadmin')");
mysqli_stmt_bind_param($stmt, 'sss', $username, $hash, $username);

// Church usernames have no unique key, so check before inserting.
$check = mysqli_prepare($conn, 'SELECT id FROM users WHERE username = ?');
mysqli_stmt_bind_param($check, 's', $username);
mysqli_stmt_execute($check);
if (mysqli_fetch_row(mysqli_stmt_get_result($check))) {
    fwrite(STDERR, "That username already exists.\n");
    exit(1);
}
mysqli_stmt_execute($stmt);
echo "Administrator '$username' created.\n";
