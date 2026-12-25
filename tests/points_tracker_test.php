<?php
require_once __DIR__ . '/harness.php';

echo "Points tracker\n";
$app = new App(__DIR__ . '/../points-tracker');

/** A password with characters that break string escaping or HTML if handled carelessly. */
const AWKWARD = "it's a \\ <long> \"pass\" & more";

function sign_up(App $app, string $username, string $password): void
{
    $app->client()->post('signup.php', [
        'username' => $username, 'password' => $password, 'confirm_password' => $password,
        'name' => 'Test Student', 'email' => "$username@example.test",
    ]);
}

function log_in(App $app, string $username, string $password): array
{
    $client = $app->client();
    return [$client, $client->post('login_revamped.php', ['username' => $username, 'password' => $password])];
}

function stored(App $app, string $username): string
{
    return (string) $app->value("SELECT password FROM users WHERE username = '$username'");
}

check('sign up stores a hash, never the password', function () use ($app) {
    sign_up($app, 'ana', AWKWARD);
    expect(stored($app, 'ana') !== '', 'the account was not created');
    expect(password_verify(AWKWARD, stored($app, 'ana')), 'stored value is not a hash of the password: ' . stored($app, 'ana'));
});

check('the right password signs in and a wrong one does not', function () use ($app) {
    [, $right] = log_in($app, 'ana', AWKWARD);
    expect($right['location'] === 'student_dashboard.php', 'right password was refused');
    [, $wrong] = log_in($app, 'ana', 'not the password');
    expect($wrong['location'] === '' && str_contains($wrong['body'], 'Invalid login'), 'wrong password was not refused');
});

check('changing the password stores a hash of the new one', function () use ($app) {
    [$client] = log_in($app, 'ana', AWKWARD);
    $bad = $client->post('change_password.php', ['current_password' => 'wrong', 'new_password' => 'second-pass', 'confirm_password' => 'second-pass']);
    expect(str_contains($bad['location'], 'incorrect_current_password'), 'a wrong current password was accepted');
    $good = $client->post('change_password.php', ['current_password' => AWKWARD, 'new_password' => 'second-pass', 'confirm_password' => 'second-pass']);
    expect(str_contains($good['location'], 'password_changed'), 'change was refused: ' . $good['location']);
    expect(password_verify('second-pass', stored($app, 'ana')), 'new password is not stored as a hash');
});

check('an admin reset gives a one-time random password, not a shared one', function () use ($app) {
    sign_up($app, 'ben', 'ben-password');
    sign_up($app, 'boss', 'boss-password');
    $app->db->query("UPDATE users SET role = 'super_admin' WHERE username = 'boss'");
    [$admin] = log_in($app, 'boss', 'boss-password');
    $id = $app->value("SELECT id FROM users WHERE username = 'ben'");

    $page = $admin->post('wipe_data.php', ['reset_password' => '1', 'user_id' => $id]);
    expect(!str_contains($page['body'], '00000000'), 'the page still uses the shared password 00000000');
    expect(preg_match('/data-temp-password="([^"]+)"/', $page['body'], $match) === 1, 'no temporary password was shown');
    $temporary = $match[1];
    expect(strlen($temporary) >= 10, 'temporary password is too short');
    expect(password_verify($temporary, stored($app, 'ben')), 'temporary password is not stored as a hash');

    $again = $admin->post('wipe_data.php', ['reset_password' => '1', 'user_id' => $id]);
    preg_match('/data-temp-password="([^"]+)"/', $again['body'], $second);
    expect($second[1] !== $temporary, 'two resets produced the same password');

    [, $old] = log_in($app, 'ben', 'ben-password');
    expect($old['location'] === '', 'the old password still works');
    [$student, $login] = log_in($app, 'ben', $second[1]);
    expect($login['location'] === 'student_dashboard.php', 'temporary password was refused');
    expect(str_contains($student->get('student_dashboard.php')['body'], 'Change your password'), 'no prompt to change it');

    $student->post('change_password.php', ['current_password' => $second[1], 'new_password' => 'my-own-pass', 'confirm_password' => 'my-own-pass']);
    expect(!str_contains($student->get('student_dashboard.php')['body'], 'Change your password'), 'prompt stayed after changing');
});

check('the migration hashes old plain-text rows and is safe to run twice', function () use ($app) {
    // An existing install: plain-text rows and no must_change_password column.
    $columns = $app->db->query("SHOW COLUMNS FROM users LIKE 'must_change_password'")->num_rows;
    if ($columns) {
        $app->db->query('ALTER TABLE users DROP COLUMN must_change_password');
    }
    $app->db->query("INSERT INTO users (username, password) VALUES ('old', 'plain-old-pass'), ('reset', '00000000')");

    [$code, $output] = $app->script('scripts/migrate_passwords.php');
    expect($code === 0, "migration failed: $output");
    expect(password_verify('plain-old-pass', stored($app, 'old')), 'plain-text row was not hashed');
    expect((int) $app->value("SELECT must_change_password FROM users WHERE username = 'reset'") === 1, 'shared-password account is not asked to change it');

    $before = stored($app, 'old');
    [$code] = $app->script('scripts/migrate_passwords.php');
    expect($code === 0 && stored($app, 'old') === $before, 'second run changed an already hashed password');
    [, $login] = log_in($app, 'old', 'plain-old-pass');
    expect($login['location'] === 'student_dashboard.php', 'migrated user cannot sign in');
});

check('the setup script creates an admin who can sign in', function () use ($app) {
    [$code, $output] = $app->script('scripts/create_admin.php', ['root'], "a-strong-admin-pass\n");
    expect($code === 0, "script failed: $output");
    expect(password_verify('a-strong-admin-pass', stored($app, 'root')), 'password is not stored as a hash');
    [, $login] = log_in($app, 'root', 'a-strong-admin-pass');
    expect($login['location'] === 'admin_dashboard.php', 'new admin cannot sign in');
});

$app->close();
