# Points Tracker

A PHP and MySQL application for QR booth check-ins, student points, redemption history and administrator dashboards.

## Setup

Requires PHP 8.2+ with mysqli and MySQL/MariaDB.

1. Create a local database named `portfolio_demo` and import `schema.sql`.
2. Copy `config.php.example` to `config.php` and set your local database credentials.
3. Create the first administrator: `php scripts/create_admin.php admin`. Students sign up on the site.
4. Run `php -S 127.0.0.1:8000` and open the local address.

QR scanning requires browser camera permission. Localhost supports camera access; remote use requires HTTPS. Frontend CDN libraries require internet access.

## Development notes

`schema.sql` was reconstructed from the application queries and may need reconciliation with other database versions. Passwords are stored with PHP's `password_hash`. An admin reset gives a one-time random password and asks the student to change it.

For an existing database from an earlier version, back it up and run `php scripts/migrate_passwords.php` once.

Images are placeholders. Add your own assets and records through local configuration, and keep credentials and user data out of version control.
