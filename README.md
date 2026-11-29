# Libora

A personal AI prompt and skill library, using the Sage design: warm white surfaces, soft green navigation, forest-green actions, lavender skill labels, a spacious card library, and an item inspector.

## Features

- Signup, login, logout, and private libraries per account.
- Create, edit, copy, delete, and favorite prompts and skills.
- Create and rename collections; deleting a collection preserves its items as Unfiled.
- Up to ten tags per item, search across saved content, model/tag/type filters, sorting, and list/grid layouts.
- Choose one to five compatible models from a dropdown; selected models appear as removable chips.
- Manage personal models and collections in Settings. Add names such as GPT-6.2 Sol or Gemini Carbon; rename a model to update its saved-item references. Models still in use cannot be deleted.
- Responsive desktop, tablet, and phone layouts, with keyboard navigation and accessible dialogs.
- Six editable starter examples for every new account.

Compatibility labels are organizational metadata. Libora does not call model APIs, upload your prompts, or execute saved skill instructions. The requested features do not require AI inference or API keys.

## Stack and structure

HTML, CSS, plain JavaScript, PHP, and MySQL/MariaDB. No frontend framework, package installation, CDN, or build step is required.

```text
app/                     PHP validation, database, session and security helpers
public/                  The only web-accessible application directory
  assets/app.css         All application styling
  assets/sage.css        Sage cards, palette, and responsive presentation
  assets/settings.css    Personal catalogs and the model dropdown
  assets/app.js          All browser behavior
  api.php                JSON API
  index.php              HTML shell
database/schema.sql      Initial schema
scripts/                 CLI setup and local Apache deployment
tests/                   Integration and account-isolation checks
config.example.php       Example server-side settings, without real credentials
config.local.php         Your actual settings (ignored by Git)
```

Use PHP 8.4 or newer for production, with PDO MySQL, mbstring, and session extensions. PHP 8.1 syntax compatibility is retained for the existing local Bitnami installation. Tests additionally use PHP cURL. MySQL 8 or MariaDB 10.4+ can run the schema; choose a currently supported release for production.

## Existing Bitnami database

Your local app is deployed at **http://127.0.0.1/libora/**.

Your database configuration lives in `config.local.php`, outside Apache's document root. Never move the project root or that configuration into `htdocs`.

When updating an existing installation, run `scripts/migrate.php` before redeploying the public assets. The personal model catalog migration adds tables and backfills the original five choices for existing accounts; it does not change existing prompt or skill selections. Migrations are recorded so deleted choices are not reintroduced on later deployments.

For a fresh installation using an existing database:

1. Copy `config.example.php` to `config.local.php`.
2. Set the database host, port, database, username, and password there. Use a dedicated database account. Generate `app_secret` with `php -r "echo bin2hex(random_bytes(32));"`.
3. Create the tables:

   ```powershell
   & 'C:\Bitnami\wampstack-8.1.9-0\php\php.exe' scripts/migrate.php
   ```

4. Deploy public entry points and assets:

   ```powershell
   .\scripts\deploy-local.ps1
   ```

5. Open the app and choose **Create account**. Database credentials are different from a Libora account; there is no default application account or password.

The deployment script creates only `htdocs/libora/index.php`, `api.php`, a marker, and public assets. Its PHP entry points load source from this workspace. After CSS/JavaScript changes, rerun the deployment script to update the asset copies. PHP source changes are loaded directly. It refuses to overwrite an unrelated directory and does not change Apache configuration or other applications.

If no database exists, `php scripts/setup.php` can provision a new database and a randomly generated limited application credential. It asks for administrator credentials through the local terminal and does not retain them. It refuses to overwrite an existing configuration. Existing schemas or users are not repurposed; if provisioning fails partway, inspect the newly created objects before retrying.

After provisioning, the runtime account needs only `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on Libora's database. Run migrations with a separate account permitted to create/alter tables. Keep configuration readable only by your user and the Apache service account, and exclude it from shared backups and public archives.

## Other hosting and mobile devices

Point Apache's document root or Alias at `public/`, not the repository root. Keep the parent application directory readable by PHP, and disable directory listings. In production, disable PHP display_errors, use a supported patched PHP/MySQL/Apache stack, HTTPS, and a private database listener.

Local HTTP works only through loopback (`127.0.0.1` or `::1`). Access from another device requires HTTPS. The mobile interface can be tested through browser device emulation locally. To use an actual phone, configure an HTTPS hostname and trusted certificate, and open that hostname on the phone; `127.0.0.1` on a phone refers to the phone itself.

If deploying behind a TLS reverse proxy, configure the web server to pass trusted HTTPS state to PHP. The app deliberately does not trust forwarded headers supplied by arbitrary clients.

## Verification

```powershell
$phpExecutable = 'C:\Bitnami\wampstack-8.1.9-0\php\php.exe'
Get-ChildItem app,public,scripts,tests -Filter *.php -Recurse |
    ForEach-Object { & $phpExecutable -l $_.FullName }
node --check public/assets/app.js
```

Integration tests require an isolated `libora_test` or `libora_ci` database and refuse to use a production database name. `tests/provision-local.php` expects a separate disposable MariaDB instance on port 3307. Set `LIBORA_CONFIG_FILE` to its generated `.runtime/test.config.php`, start `php -S 127.0.0.1:8088 -t public`, then run `php tests/integration.php http://127.0.0.1:8088` with the same environment variable. Do not start the test server with production configuration.

GitHub Actions provisions its own MySQL database, checks syntax, and runs the same integration suite. CI credentials in the workflow are disposable service credentials, never production secrets.

## Version control

Repository: https://github.com/KokYeeChan/Libora

Keep `config.local.php`, `.runtime/`, and generated `output/` assets out of Git. The repository contains a security review in `SECURITY.md`. Routine updates can be committed and pushed to `main`; for collaborative changes, use a branch and pull request.
