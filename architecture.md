# Architecture and Design

## Platform and runtime facts
This is a flexible Webdev project with server support enabled and the platform-managed database disabled. The approved data store is external TiDB Cloud, reached through PHP's MySQLi/PDO MySQL driver and a protected environment configuration. At project start the sandbox has neither PHP nor Composer, and there are no TiDB credentials; the implementation therefore needs a PHP toolchain installed for Preview and an explicit, honest integration validation boundary. The project can use a Dockerfile and server deployment contract, but no Docker daemon is installed in this sandbox.

## Runtime architecture
- CodeIgniter 4 is the only application framework and backend. Apache with `mod_rewrite` in PHP 8.2+ is the production container runtime; CI4's `spark serve` serves development Preview on the Webdev runtime port.
- `public/index.php` is the HTTP entry point. Routes dispatch into public controllers or protected admin controllers. A health route is unauthenticated and database-independent for runtime readiness.
- MVC organization: public controllers for home and each content area; admin controllers for dashboard/content/settings/users/roles/logs; CI4 models per domain; reusable public/admin layout and components; Auth and Permission filters; reusable media and audit services; migrations and seeders.
- MySQL-compatible connection uses CI4's MySQLi/PDO driver, TLS verification, Query Builder and environment-based host/port/schema/user/password/SSL settings. Never place TiDB credentials in source or frontend configuration. Dev, demo, and production can share the same code/config schema but not silently substitute another primary DB.
- Application-owned admin accounts use `password_hash()`/`password_verify()` and CI4 sessions stored in the TiDB session table. Regenerate IDs on authentication and enforce idle expiry, login throttling, CSRF and server-side RBAC. Use HTTPS-aware `SameSite=None; Secure` cookies in embedded HTTPS Preview. Password-reset tokens are random, hashed at rest, short-lived and single-use; delivery uses SMTP configured through server-side environment values.
- Build schema incrementally via CI4 migrations in foreign-key dependency order. Seed only initial roles, permissions and optional demonstrator content, never overwrite live administrator/content changes. Wrap related writes and activity recording where consistency requires.
- Uploads are allow-listed, MIME-checked, size/dimension-limited and written with unique names to non-executable image storage paths. A local disk adapter supports development; production uses configurable S3-compatible object storage (or mounted durable media storage), because container filesystems are ephemeral. Only image paths/keys are persisted in TiDB.
- Third-party front-end assets use Bootstrap 5 and Bootstrap Icons. Initial page routes are documented in `public/manus-routes.json`.

## Planned project structure
`app/Config`, `app/Controllers` (public and `Admin/`), `app/Filters`, `app/Models`, `app/Services`, `app/Database/Migrations`, `app/Database/Seeds`, and `app/Views/{layouts,public,admin,components}`; `public/uploads` for local-development files; `tests`; root `.env.example`, `Dockerfile`, `composer.json`/lockfile, and `README.md`.

## Data model
Create the 14 requested logical tables with application-appropriate statuses, UTC timestamps, primary keys, unique keys and indexes. Roles and permissions connect through `role_permissions`; admin accounts reference roles. Pastors reference their assigned church in `church_locations`; related records and content ownership use supported FKs. Gallery images reference albums; reset tokens and activity logs index frequent lookup fields. No secrets are stored in the database except hashes/tokens and normal application data.

## Visual direction
Three tailored options considered (low tail probabilities as required when no reference is supplied): **Contemporary ecclesiastical editorial** (p=0.06), a restrained typographic, high-contrast publication aesthetic; **archival parish bulletin modernism** (p=0.04), a paper-and-ink civic notices aesthetic; **warm stone-and-gold civic heritage** (p=0.08), a calm community-centred visual language with deep evergreen and antique-gold accents. Selected: warm stone-and-gold civic heritage.

- **Design Movement:** Contemporary heritage editorialism—grounded in civic architecture and parish print, interpreted with modern spacing and accessibility.
- **Core Principles:** community-first, legible at a glance, quiet dignity, and practical access to service information.
- **Color Philosophy:** warm limestone and paper-like surfaces provide openness; deep evergreen anchors trust; muted antique gold marks faith, ceremony, and key actions without appearing ostentatious.
- **Layout Paradigm:** editorial bands that alternate a spacious hero, service/call-to-action rail, community stories, and practical information; nested pages use clear left-aligned reading columns and compact card rows rather than a centered dashboard grid.
- **Signature Elements:** thin gold rules and corner marks; softly arched image masks referencing church windows; small uppercase service labels with generous tracking.
- **Interaction Philosophy:** visible keyboard focus, restrained hover feedback, clear confirmation for destructive actions, and direct pathways to announcements, service times and locations.
- **Animation:** short, reduced-motion-aware opacity/position transitions only; no parallax, automatic carousel or motion that delays access.
- **Typography System:** an expressive, readable serif for headlines and a clean sans serif for interface/body text; system-safe fallbacks with sensible line length, high contrast and responsive scaling.
- **Brand Essence:** a dependable digital doorway into worship and community life; welcoming, steady, service-minded.
- **Brand Voice:** warm, plain-spoken and invitational. Example: “Faith is lived together.” “Find a place to worship, serve, and belong.”
- **Wordmark & Logo:** an original UCC wordmark paired with a compact line-art open doorway/window emblem; not a default text logo.
- **Signature Brand Color:** deep evergreen, supported by antique brass and limestone neutrals.

## Operational caveats
A TiDB endpoint and account have not yet been supplied, so live connectivity, database migrations against the user's cluster and sync of real website content are unverified until the protected database values are configured. SMTP and durable S3-compatible upload credentials are also external configuration items; provide clear local setup instructions and graceful errors rather than making the UI appear to perform successful production actions when they cannot.