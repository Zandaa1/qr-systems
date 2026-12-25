# Church Membership QR

Membership records, QR identification, attendance, organization roles and inventory workflows.

Sanitized source-code portfolio demonstration. This is an independent export; no production data or account access is provided.

## Local setup

1. Use a local PHP 8.2+ installation with mysqli, PDO MySQL, mbstring and MySQL/MariaDB. Do not expose this legacy demonstration to the internet.
2. Create an empty local database named `portfolio_demo` and a dedicated local database user. Import `schema.sql` into that database; it contains no accounts or record rows.
3. Copy `config.php.example` to `config.php` and fill in your own local database username/password. Keep this file ignored and private.
4. If `composer.json` is present, install its declared dependencies with Composer. Libraries and generated dependencies are not bundled.
5. Run `php -S 127.0.0.1:8000` from this directory. Open the local address. Camera scanning requires a browser that permits camera access on localhost; HTTPS is needed for remote camera/PWA use.
6. Create the first administrator: `php scripts/create_admin.php admin`. There are no supplied logins. Add other accounts and synthetic records from the app. Never use real passwords or personal records.

Passwords are stored with PHP's `password_hash`; plain-text values are never accepted. For an existing database from an earlier version, back it up and run `php scripts/migrate_passwords.php` once.

## Verification and limitations

This export was reviewed as source and checked with PHP syntax lint. Database import, account provisioning, browser flows, printing, document generation, QR scanning and external services have not been validated end to end. Schema versions may need reconciliation with later queries. CDN libraries require internet access. Original uploads, documents, operational configuration and images were withheld; neutral generated placeholders supplied in this release are synthetic and are not screenshots or institutional records. Placeholder panoramas/maps are illustrative and do not reproduce actual locations. Existing tests may require optional Node/browser tooling, a configured local database and synthetic fixtures; they are not proof of a complete working installation.

The former bulk sample generator is disabled. Supply your own synthetic organization hierarchy before testing membership and scoped roles.

## Rights

No new license grant is made by this export. Original third-party library notices remain applicable. Public visibility does not grant redistribution rights to original institutional content.

## Local 2FA regression

Enrollment QR codes are rendered locally with the existing chillerlan dependency; OTP secrets are never submitted to an external QR-generation service. After installing the locked Composer dependencies, run `php -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec tests/local_2fa_test.php`. This network-free test checks SVG enrollment output, route provider selection, and valid/invalid/expired TOTP verification without a database. The institution name and location in demonstration templates are fictional.
