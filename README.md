<p align="center">
  <img src="docs/banner.png" alt="QR Systems" width="100%">
</p>

<h1 align="center">QR Systems</h1>

<p align="center">Two PHP and MySQL applications built around QR codes: an event points tracker and a church membership system.</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP%208.2%2B-3D5AFE?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.2+">
  <img src="https://img.shields.io/badge/MySQL-10112B?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/QR%20codes-FF6B2C?style=for-the-badge" alt="QR codes">
  <img src="https://img.shields.io/badge/Tested-C6F432?style=for-the-badge" alt="Tested">
</p>

<p align="center"><a href="#the-two-apps">The two apps</a> · <a href="#screenshots">Screenshots</a> · <a href="#password-handling">Password handling</a> · <a href="#tests">Tests</a> · <a href="#known-limitations">Known limitations</a></p>

Published as cleaned portfolio copies with no real data.

## The two apps

| App | What it does |
| --- | --- |
| [**Points tracker**](points-tracker) | QR booth check-ins, student point balances, redemption history and admin dashboards |
| [**Church membership**](church-membership) | Membership records, QR identification, attendance, organization roles and inventory, with two-factor sign-in |

Each folder has its own setup steps.

## Screenshots

The points tracker, student view:

<p align="center">
  <img src="docs/screenshots/points-login.png" alt="Welcome screen" width="30%">
  <img src="docs/screenshots/points-student.png" alt="Student dashboard with point balance" width="30%">
  <img src="docs/screenshots/points-history.png" alt="Points history" width="30%">
</p>

The admin dashboard:

<p align="center">
  <img src="docs/screenshots/points-admin.png" alt="Admin dashboard" width="90%">
</p>

<sub>Screenshots use made-up demo data. Placeholder artwork is shown as plain colour, and dated event notices are hidden.</sub>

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

---

<p align="center">
  Built by <a href="https://zandaa.dev">Jason "Zandaa" Mangahas</a> ·
  <a href="https://github.com/Zandaa1">More projects</a> ·
  <a href="https://www.linkedin.com/in/jasonmangahas/">LinkedIn</a>
</p>
