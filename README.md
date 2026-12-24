# Universal Church of Christ — Website & Admin System

A deployable PHP 8.2+/CodeIgniter 4 MVC application backed by TiDB Cloud's MySQL-compatible endpoint. Public content and the administrator portal share the same database. This is application code, not a static mock-up.

## Current project state

The TiDB Cloud Starter cluster was created for the church project in AWS Singapore (`ap-southeast-1`) with the spending limit explicitly set to `$0`. The Starter tier is quota-limited; its published allowance is 5 GiB row storage, 5 GiB columnar storage, and 50 million request units per month. At the `$0` spending limit, quota exhaustion throttles access rather than permitting unexpected paid usage. See [TiDB Starter tier details](https://docs.pingcap.com/tidbcloud/select-cluster-tier/) and [pricing details](https://www.pingcap.com/tidb-cloud-starter-pricing-details/). The cluster still needs its generated password saved and supplied through protected server configuration before this application can connect. No password belongs in Git, browser JavaScript, or ordinary chat.

## Requirements

PHP 8.2+ with `intl`, `mbstring`, `mysqli` (and optionally `pdo_mysql`), `fileinfo`, `json`, and `openssl`; Composer 2; a TiDB Cloud MySQL-compatible cluster; and Apache/Nginx with HTTPS in production. Docker deployment is included. Node.js, Supabase, and Firebase are not used as the backend.

## Local setup

1. Copy `.env.example` to `.env`. Keep `.env` out of version control.
2. In TiDB Cloud, open the cluster **Connect** details, enable the public endpoint if the hosting environment requires it, and copy the exact host and cluster-prefixed username. Create/save the root password in the TiDB console. Use the protected deployment secret store for `TIDB_PASSWORD`; do not paste the value in source files or commit it.
3. Set `TIDB_HOST`, `TIDB_PORT=4000`, `TIDB_USERNAME`, `TIDB_PASSWORD`, `TIDB_DATABASE=universal_church`, and `TIDB_SSL_CA=/etc/ssl/certs/ca-certificates.crt`. TiDB public endpoints require TLS. The MySQLi connector verifies the CA; do not disable certificate verification. See [TiDB TLS guidance](https://docs.pingcap.com/tidbcloud/secure-connections-to-serverless-clusters/) and [CI4 database configuration](https://codeigniter.com/user_guide/database/configuration.html).
4. Install packages, then initialize the schema using either the migration or the root [`database.sql`](./database.sql) file. To use the SQL file, import it in TiDB SQL Editor with your cluster account. Then run the seeder in either case:

   ```bash
   composer install
   # Choose one schema setup method:
   php spark migrate
   # Or import database.sql in TiDB SQL Editor instead of running the migration.
   php spark db:seed InitialSetup
   ```

   The seed creates the built-in `Super Admin`, `Content Admin`, and `Editor` roles, the module/action permissions, and safe editable site defaults. It deliberately does **not** create an account with a published default password.
6. Create the first administrator. Use a temporary runtime secret injection (not a password in shell history or a committed `.env`): set `BOOTSTRAP_ADMIN_NAME`, `BOOTSTRAP_ADMIN_USERNAME`, `BOOTSTRAP_ADMIN_EMAIL`, and `BOOTSTRAP_ADMIN_PASSWORD` (14 or more characters), then run:

   ```bash
   php spark church:admin:create
   ```

   Remove those bootstrap secrets immediately after the command succeeds. Sign in at `/admin/login`.
7. For a local HTTP-only development session, use `SESSION_COOKIE_SECURE=false`, `SESSION_COOKIE_SAMESITE=Lax`, and `FORCE_HTTPS=false`. Run `php spark serve --host 0.0.0.0 --port 8080`; browse `http://localhost:8080`. For HTTPS Preview or production behind a TLS-terminating proxy, keep `SESSION_COOKIE_SECURE=true` and `SESSION_COOKIE_SAMESITE=None`, and set `TRUSTED_PROXY_IPS` to the proxy's exact IP addresses/CIDRs so CI4 accepts `X-Forwarded-Proto`. Do not trust every address (`0.0.0.0/0`).

## Database schema and admin capabilities

The migration creates the required `admin_users`, `admin_roles`, `admin_permissions`, `role_permissions`, `announcements`, `events`, `pastors`, `officers`, `church_locations`, `gallery_albums`, `gallery_images`, `website_settings`, `activity_logs`, and `password_resets` tables, plus `ci_sessions`. It includes unique keys, query indexes, InnoDB foreign keys, timestamp columns, pastor/location relationships, cascade/null behavior, and an idempotent rollback.

Public routes include Home, announcement and event listings/details, pastor and officer pages, church locations, gallery albums, and album photos. Admin routes include dashboard; searchable, filterable, paginated CRUD; safe media uploads; website settings; administrator accounts; role/permission management; and activity logs. Published records are read from TiDB. The admin portal uses CI4 filters, CSRF validation, per-action server-side RBAC, password hashing, session ID regeneration, 30-minute idle timeout by default, secure cookie options, IP-based login and password-reset throttling, one-hour hashed single-use reset tokens, and escaped content output. Reset emails require SMTP settings described below.

The editor role receives read/create/edit permissions and no delete permissions by default. Content Admin can manage the six public content modules. Super Admin has full access; it is protected from role editing, and an administrator cannot deactivate their own current account.

## Password reset email

Configure `MAIL_PROTOCOL=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_EMAIL`, and `MAIL_FROM_NAME` as server environment values. Port 587 with STARTTLS is the default. Until a valid mail transport is configured, the site still responds with a generic recovery message, but email delivery will not succeed; never expose reset tokens in logs or browser output.

## Upload storage

Uploads are validated by server-detected MIME, maximum 3 MiB size and an 8,000-pixel dimension cap, renamed with cryptographically random names, and limited to JPEG/PNG/WebP. Records store relative paths in TiDB. The Apache upload directory denies executable extensions and directory listing. In production, persist `public/uploads` on a durable volume or object store and back it up; ephemeral container filesystems are not suitable for church photos. The included Compose file provisions a named uploads volume.

## Docker deployment

Set `.env` with the live TiDB values and a public HTTPS `app.baseURL`. Set `TRUSTED_PROXY_IPS` to the exact TLS proxy addresses/CIDRs (the included loopback default is for managed Preview), then:

```bash
docker compose up --build -d
docker compose exec app php spark migrate
docker compose exec app php spark db:seed InitialSetup
```

Create the first account by injecting the temporary `BOOTSTRAP_ADMIN_*` values into the app container and running `docker compose exec app php spark church:admin:create`, then remove them. Put a TLS-terminating reverse proxy in front of port 8080, forward the original HTTPS scheme using a trusted proxy configuration, and set `FORCE_HTTPS=true` / `SESSION_COOKIE_SECURE=true`. The web server document root must be `public/`, never the repository root. Back up TiDB and the uploads volume separately. Do not run development mode in production.

For a plain Apache deployment, use `public/` as `DocumentRoot`, enable `mod_rewrite`, keep `.env` outside the document root, and make `writable/` and `public/uploads/` writable by the PHP user. Nginx deployments need an equivalent `try_files $uri $uri/ /index.php?$query_string;` rule and must deny script execution under `/uploads/`.

## Useful commands

```bash
php spark routes
php spark migrate:status
php spark migrate:rollback   # destructive to the latest migration; back up first
composer test
```

The app is ready for functional DB checks once the protected TiDB credentials and schema are available. Until then, the public homepage and admin login render a safe setup state; no claim is made that TiDB connectivity or migrations have been live-validated.
