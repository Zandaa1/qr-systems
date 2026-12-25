<?php
require_once __DIR__ . '/harness.php';

echo "Church membership\n";
$app = new App(__DIR__ . '/../church-membership');

function add_user(App $app, string $username, string $stored, string $role): int
{
    $stmt = $app->db->prepare('INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('ssss', $username, $username, $stored, $role);
    $stmt->execute();
    return $app->db->insert_id;
}

function csrf(string $html): string
{
    preg_match('/name="csrf_token" value="([a-f0-9]+)"/', $html, $match);
    return $match[1] ?? '';
}

function log_in(App $app, string $username, string $password): array
{
    $client = $app->client();
    $token = csrf($client->get('index.php')['body']);
    return [$client, $client->post('index.php', ['csrf_token' => $token, 'username' => $username, 'password' => $password])];
}

function stored(App $app, string $username): string
{
    return (string) $app->value("SELECT password FROM users WHERE username = '$username'");
}

check('a hashed account signs in', function () use ($app) {
    add_user($app, 'chief', password_hash('chief-password', PASSWORD_DEFAULT), 'superadmin');
    [, $login] = log_in($app, 'chief', 'chief-password');
    expect($login['location'] === 'main.php', 'sign in failed: ' . $login['status']);
});

check('a plain-text value in the database never signs in', function () use ($app) {
    add_user($app, 'legacy', 'legacy-password', 'staff');
    [, $login] = log_in($app, 'legacy', 'legacy-password');
    expect($login['location'] === '', 'a plain-text password was accepted');
});

check('confirming a deletion does not accept a plain-text password', function () use ($app) {
    [$client] = log_in($app, 'chief', 'chief-password');
    $target = add_user($app, 'target', password_hash('x-password', PASSWORD_DEFAULT), 'staff');
    $token = csrf($client->get('users.php')['body']);
    $request = ['csrf_token' => $token, 'delete_user' => '1', 'target_user_id' => $target, 'admin_password_confirm' => 'chief-password'];

    $hash = stored($app, 'chief');
    $app->db->query("UPDATE users SET password = 'chief-password' WHERE username = 'chief'");
    $client->post('users.php', $request);
    expect((int) $app->value("SELECT COUNT(*) FROM users WHERE id = $target") === 1, 'deleted using a plain-text comparison');

    $app->db->query("UPDATE users SET password = '$hash' WHERE username = 'chief'");
    $client->post('users.php', $request);
    expect((int) $app->value("SELECT COUNT(*) FROM users WHERE id = $target") === 0, 'the correct password no longer confirms a deletion');
});

check('the migration hashes old plain-text rows and is safe to run twice', function () use ($app) {
    [$code, $output] = $app->script('scripts/migrate_passwords.php');
    expect($code === 0, "migration failed: $output");
    expect(password_verify('legacy-password', stored($app, 'legacy')), 'plain-text row was not hashed');
    $before = stored($app, 'legacy');
    [$code] = $app->script('scripts/migrate_passwords.php');
    expect($code === 0 && stored($app, 'legacy') === $before, 'second run changed an already hashed password');
    [, $login] = log_in($app, 'legacy', 'legacy-password');
    expect($login['location'] === 'main.php', 'migrated user cannot sign in');
});

check('the setup script creates a superadmin who can sign in', function () use ($app) {
    [$code, $output] = $app->script('scripts/create_admin.php', ['owner'], "a-strong-admin-pass\n");
    expect($code === 0, "script failed: $output");
    expect(password_verify('a-strong-admin-pass', stored($app, 'owner')), 'password is not stored as a hash');
    [, $login] = log_in($app, 'owner', 'a-strong-admin-pass');
    expect($login['location'] === 'main.php', 'new admin cannot sign in');
});

$app->close();
