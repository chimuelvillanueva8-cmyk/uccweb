# Requirements

## Product
Build a deployable, responsive Church of Christ website and admin management application. It must be a real CodeIgniter 4 MVC application on PHP 8.2 or newer—not a static prototype—and the public site and administration portal must use the same TiDB Cloud database through its MySQL-compatible interface.

## Technology and operations
- CodeIgniter 4, PHP 8.2+, Composer, Apache/PHP-compatible hosting, HTML5, CSS3, JavaScript, Bootstrap 5 and Bootstrap Icons.
- CI4 Models and Query Builder, RESTful routes where suitable, migrations, seeders, session/authentication filters, and environment-driven configuration.
- TiDB host, port, database, username, password, and TLS settings remain server-side and outside source control. No managed Manus database, Supabase, Firebase, or Node.js application backend.
- Provide install, configuration, migration/seed, and deployment instructions, with safe sample environment values only. TiDB credentials are not yet configured, so a live connection cannot be claimed or verified.

## Database
Create indexed, appropriately typed, InnoDB-compatible tables for `admin_users`, `admin_roles`, `admin_permissions`, `role_permissions`, `announcements`, `events`, `pastors`, `officers`, `church_locations`, `gallery_albums`, `gallery_images`, `website_settings`, `activity_logs`, and `password_resets`. Use timestamps and status fields, enforce supported foreign keys, and explicitly connect pastors to church locations. Important multi-table actions use transactions.

## Public experience
Provide Home, announcement index/detail, event index/detail, pastor index/detail, officer index/detail, church-location index, gallery index, and gallery-album views. Published content is queried from the configured database. Use reusable layouts, navigation, footer, and content cards. The visual tone should feel welcoming and dignified, not like an off-the-shelf admin theme.

## Admin experience
Provide a dashboard; management for announcements, events, pastors, officers, church locations, galleries, website settings, administrator accounts, roles/permissions, and activity logs. Content modules support create, view, edit, delete, search/filter, pagination, validation, and success/error messages. Image-capable modules support safe image replacement/removal. Server-side authorization is mandatory.

## Security and account flows
Implement username/email login, `password_hash()` and `password_verify()`, session-based authentication with regeneration after login, logout, protected admin routes, role/permission filters, idle expiration, CSRF protection, XSS escaping, Query Builder/prepared statements, login rate limiting, and secure password reset token handling. Reset email delivery requires a mail transport; document SMTP configuration and report when no transport is configured instead of exposing reset tokens. Use secure session-cookie attributes on HTTPS Preview/public hosting and keep credentials out of browser bundles and logs.

## Media
Validate upload extension, actual image MIME, size and dimensions; use randomized filenames and disallow executable uploads. Store paths in TiDB. The local filesystem is acceptable for development, but deployment containers are ephemeral; support/document durable S3-compatible media configuration or an external durable upload volume before production use.

## Delivery constraints and acceptance
- Use a PHP/Apache Docker deployment contract and a live development preview where the sandbox can run the required PHP toolchain.
- Include migrations, seed data, secure `.env.example`, `Dockerfile`, and deployment documentation.
- Do not claim live TiDB or SMTP validation without those services and protected credentials. Do not enable the platform-managed database as a substitute for TiDB.
- Verify source syntax, migrations/query compatibility to the extent an available MySQL-compatible test environment permits, and HTTP readiness. Report any unverified external integration clearly.