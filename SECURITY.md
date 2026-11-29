# Security review

## Application controls

- Passwords are hashed with PHP bcrypt at cost 12; raw passwords are not stored or returned. Password inputs are validated before hashing and login uses a generic failure message and dummy hash for unknown accounts.
- Sessions use strict mode, cookie-only IDs, HttpOnly, SameSite=Lax, and Secure over HTTPS. Authentication regenerates the session ID and CSRF token. Idle sessions expire after 30 minutes and absolute sessions after eight hours. Separate installations have separate session-cookie names and application paths.
- All state changes require POST, JSON, and a cryptographically random session-bound CSRF token. GET endpoints only read data; no CORS access is enabled.
- Login and signup are rate-limited using atomic database counters, independently of the browser session. Rate-limit identifiers are HMAC hashes, and expired entries are cleaned up.
- All application SQL values use prepared statements with native PDO prepares. Record updates and reads are scoped to the authenticated user. Collection ownership and model-list membership are checked before assignment; client-supplied user IDs are ignored. Model mutations and item saves lock the account row in a transaction to avoid catalog changes racing item validation. Model renames update item references atomically, and deletion is rejected while references remain.
- Server validation enforces item type, content size, identifiers, strict boolean fields, tag limits, and one to five distinct labels from the user's own model list. Model names are limited to 80 characters and each account can have up to 200 catalog entries. Requests have a bounded body size and JSON depth.
- User content is rendered exclusively through text nodes, textContent, and form values. Saved HTML, Markdown, and skill instructions are never executed. There is no dynamic code evaluation, raw HTML rendering, file upload, or server-side outbound fetch.
- CSP restricts scripts, styling, and connections to the same origin, disables embedding and plugins, and blocks base-tag injection. Responses set nosniff, no-referrer, permissions restrictions, and no-store. HTTPS responses include HSTS. PHP's version header is removed.
- Non-loopback requests require HTTPS. Spoofed forwarded-protocol headers do not bypass that rule.
- Database settings and app secrets live outside the public directory and are ignored by Git. Public deployment contains only entry-point wrappers and static assets. Client files contain no database password or API key. CSRF tokens are intentionally readable by the client and are not login credentials.
- Error responses do not reveal SQL, database credentials, server paths, or exception traces. Server logs contain an opaque reference, exception class, and code, without submitted prompts or passwords.

## Verification performed

PHP syntax and JavaScript syntax checks; an integration suite with 63 assertions covering authentication, cookies, CSP, private cache headers, password hashing, CSRF, malformed requests, account isolation for items, collections, and model catalogs, cross-account collection/model assignment, model and tag validation, safe content round trips, custom model creation and renaming, deletion protection for models in use, CRUD persistence, logout, and rate limiting. Tests run on a separate MariaDB database and leave the application's database untouched. Separate migration checks verify that backfilling the catalog and repeating the migration preserve existing selections.

Browser QA covers signup, editing and saving a prompt, the model dropdown and five-selection limit, adding models and collections in Settings, search, list/grid layout, and responsive desktop/mobile rendering. Apache checks verify that private config, source, schema, tests, and Git files are not publicly accessible. See the latest task report for actual check outcomes; CI checks run independently when GitHub Actions is enabled.

## Deployment findings and limits

The existing Bitnami runtime is PHP 8.1.9 and MariaDB 10.4.25. PHP 8.1 reached end of security support on December 31, 2025: https://www.php.net/eol.php. Upgrade the server stack to supported patched releases before internet-facing deployment. PHP's currently supported branches are listed at https://www.php.net/supported-versions.php. This task does not upgrade the user's shared Bitnami installation.

Runtime credentials should have only SELECT, INSERT, UPDATE, and DELETE on Libora's database. Table setup may require broader privileges temporarily, ideally through a separate migration account. A pre-existing user can have broader grants; the application does not revoke an administrator's grants automatically.

This version provides email/password login without email verification, password recovery, MFA, or shared/public libraries. These are separate product features, not silently simulated. Account enumeration through duplicate-email signup feedback is possible; login failures remain generic. Rate limiting protects against repeated attempts but is not a substitute for edge traffic controls on a public service.

The library currently loads a user's records into memory for client-side search. Very large libraries will need pagination, server-side search, and per-account storage quotas. Anyone with database, PHP process, or operating-system administrative access can access stored content; storage is not end-to-end encrypted. Secure backups and host access remain operator responsibilities.

These controls and checks reduce common risks; they do not establish the absence of every vulnerability or replace an independent penetration test.
