# QR Systems

Two PHP and MySQL applications built around QR codes, published as cleaned portfolio copies with no real data.

| Folder | What it does |
| --- | --- |
| [`points-tracker`](points-tracker) | QR booth check-ins, student points, redemption history and admin dashboards |
| [`church-membership`](church-membership) | Membership records, QR identification, attendance, organization roles and inventory, with two-factor sign-in |

Each folder has its own setup steps.

## Password handling

These copies replace the password handling of earlier versions:

- Passwords are hashed with `password_hash` and checked with `password_verify`. Plain-text values are no longer accepted.
- The points tracker no longer resets accounts to a shared password. An admin reset gives a random temporary password, shown once.
- `scripts/migrate_passwords.php` upgrades an existing database, and `scripts/create_admin.php` creates the first administrator.

## Tests

The tests run each app on PHP's built-in server against a temporary database that they create and drop.
They need PHP 8.2 or newer with `mysqli` and `curl`, and a local MySQL user that can create databases.

```sh
TEST_DB_USER=root TEST_DB_PASS=yourpassword php tests/run.php
```

`TEST_DB_HOST` and `TEST_DB_SOCKET` are also read if your server is not on the default socket.

## Known limitations

These are demonstration copies and are not ready for a public server:

- The points tracker has no CSRF protection, and some admin actions run from plain links.
- Neither app renews the session ID at sign-in or limits repeated sign-in attempts.
- The church system has not been validated end to end beyond the sign-in paths covered by the tests.
