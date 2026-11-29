# Deploying Layered to production

> **Current server (since 2026-11-14 — migrated to a new Hostinger plan):**
> `217.65.157.143`, SSH port `65002`, user `u383936417`, same `layered_deploy` key.
> Site root: `~/domains/layered-eg.com/public_html` (backend in `layered-backend/`).
> Database: `u383936417_layered`. Differences from the old plan described below:
>
> - `php` on the CLI is already 8.5 — no `/opt/alt/php85` alias needed.
> - `exec()` is disabled, so `php artisan storage:link` fails. Create the link by
>   hand from `layered-backend/`:
>   `ln -s "$PWD/storage/app/public" public/storage`
>   (it stores the absolute path — redo it, and `config:cache`, if the site folder
>   is ever renamed).
> - DNS: `api` is a plain **A record → `217.65.157.143`**, bypassing Hostinger's
>   CDN (the CDN wouldn't serve the subdomain's SSL certificate). `@` and `www`
>   stay on the CDN. Email (Titan MX/SPF/DKIM records) is unchanged.
> - hPanel may offer a Node.js/Vite "build" flow for uploads because of the
>   leftover `backend/package.json` — ignore it; this is a plain PHP site.
>
> Everything below still applies with these host/user/path values swapped in.

Original target: cPanel shared hosting at `145.223.105.33`, SSH port `65002`, user `u987458845`.

- Storefront: `https://layered-eg.com`
- API + admin panel: `https://api.layered-eg.com`

Run every command below from **your own terminal**, on a network that can actually
reach port 65002 (your home network timed out during setup — use whichever
network you confirmed works).

---

## 0. Prerequisites checklist

- [ ] DNS: `layered-eg.com`, `www.layered-eg.com`, and `api.layered-eg.com` all have
      an A record pointing at `145.223.105.33`. If the domain's nameservers already
      point at this host, creating the subdomain in step 2 will add that record for
      you automatically — otherwise add it manually wherever the domain is registered.
- [ ] Your SSH key is added and authorized in cPanel → SSH Access → Manage SSH Keys.
- [ ] You can run `ssh -p 65002 u987458845@145.223.105.33` and reach a login prompt
      (not a timeout).

---

## 1. Create the MySQL database (cPanel → MySQL Databases)

1. Create a database (cPanel will prefix it, e.g. `u987458845_layered`).
2. Create a database user with a strong password.
3. Add that user to the database with **All Privileges**.
4. Write down: database name, username, password — you'll enter these directly
   into `.env` on the server in step 4 (don't paste real credentials into this
   file — it's not encrypted and could end up in git history later).

   > Double-check the exact DB name and username cPanel actually generated on
   > the MySQL Databases page (it prefixes both with your account username,
   > and can truncate long ones) before typing them into `.env` in step 4.

---

## 2. Create the `api` subdomain (cPanel → Domains / Subdomains)

This cPanel uses a per-domain layout — each domain gets its own directory under
`~/domains/<domain>/public_html/`, not a single shared `~/public_html`. So:

- Subdomain: `api`
- Domain: `layered-eg.com`
- Check **Custom folder for subdomain**
- **Folder name** (after the fixed `/public_html/` prefix): `layered-backend/public`

  Final document root (confirmed from what cPanel actually created):
  `/home/u987458845/domains/layered-eg.com/public_html/layered-backend/public`

  The Laravel app itself (`.env`, `app/`, `vendor/`, etc.) will live one level up,
  in `.../public_html/layered-backend/` — technically still inside the main
  domain's document-root tree, so step 3 adds a `.htaccess` there that blocks
  direct web access to it from the main domain. The subdomain is unaffected,
  since Apache only applies a parent folder's `.htaccess` to requests whose
  *own* document root sits above it — the subdomain's document root is
  `public/`, a level *below* that file.

The folder doesn't need to exist yet; cPanel creates it. It'll be empty until step 3.

> Since the main domain's `public_html` isn't at the classic `~/public_html`
> either, **before step 7** run `ls ~/domains/layered-eg.com/public_html` over
> SSH to confirm that's really where the storefront's files need to go — don't
> assume, since this affects where the frontend gets uploaded.

Once DNS resolves, go to **SSL/TLS Status** in cPanel and run **AutoSSL** (many
hosts do this automatically within a few minutes of a new subdomain resolving).

---

## 3. Package and upload the backend

From `d:\Layered\backend` in your own terminal. **Git Bash** (paths like `/d/...`,
`/tmp/...`):

```bash
cd /d/Layered/backend
tar --exclude='./vendor' --exclude='./.env' --exclude='./database/database.sqlite' --exclude='./bootstrap/cache/packages.php' --exclude='./bootstrap/cache/services.php' --exclude='./bootstrap/cache/config.php' -czf /tmp/backend.tar.gz .
scp -P 65002 /tmp/backend.tar.gz u987458845@145.223.105.33:~/backend.tar.gz
```

> The `./` prefix on each exclude matters — a bare `--exclude='vendor'` also
> matches `resources/views/vendor/` (the published mail-theme views), silently
> dropping the branded email templates from the upload. Anchoring to `./vendor`
> limits it to Composer's own top-level folder.
>
> The `bootstrap/cache/*.php` excludes matter too — those are Laravel's
> *compiled* provider/config cache, generated locally from a full `composer
> install` (dev packages included, e.g. `laravel/pail`). Uploading them
> overwrites the server's own production-only cache and breaks every `artisan`
> command with `Class "Laravel\Pail\PailServiceProvider" not found` until
> someone deletes them on the server and re-runs `config:cache`.

**PowerShell** instead — plain `tar --exclude` is unreliable here (Windows'
built-in `tar.exe` is actually `bsdtar`, whose exclude-pattern matching doesn't
behave the same as GNU tar and has silently re-broken this before). Build a
clean staging copy with `robocopy` first, then tar *that* with no excludes
needed at all:

```powershell
cd D:\Layered\backend
Remove-Item -Recurse -Force $env:TEMP\layered-backend-staging -ErrorAction SilentlyContinue
robocopy . $env:TEMP\layered-backend-staging /E /XF .env database.sqlite
Remove-Item -Recurse -Force "$env:TEMP\layered-backend-staging\vendor" -ErrorAction SilentlyContinue
Remove-Item -Force "$env:TEMP\layered-backend-staging\bootstrap\cache\packages.php" -ErrorAction SilentlyContinue
Remove-Item -Force "$env:TEMP\layered-backend-staging\bootstrap\cache\services.php" -ErrorAction SilentlyContinue
Remove-Item -Force "$env:TEMP\layered-backend-staging\bootstrap\cache\config.php" -ErrorAction SilentlyContinue
cd $env:TEMP\layered-backend-staging
tar -czf $env:TEMP\backend.tar.gz .
cd D:\Layered\backend
scp -i $env:USERPROFILE\.ssh\layered_deploy -P 65002 $env:TEMP\backend.tar.gz u987458845@145.223.105.33:~/backend.tar.gz
```

> **Don't use `/XD`/`/XF` for `vendor` or the `bootstrap/cache/*.php` files** —
> both match by name *anywhere* in the tree, not just at the top level, and
> this project has real collisions: `resources/views/vendor/mail/` (the
> branded email theme) also contains a folder literally named `vendor`, and
> `config/services.php` is a real, needed config file that shares a name with
> the generated `bootstrap/cache/services.php`. Excluding by name silently
> wiped out the wrong one both times this was tried. Copying everything and
> then deleting the exact, fully-qualified paths afterward has no such
> ambiguity — slower (`vendor/` gets copied before being deleted), but
> unambiguous.
>
> `/XF .env database.sqlite` is safe as-is — both are exact filenames with no
> collisions elsewhere in the project, and `/XF` matches whole filenames only
> (`.env` doesn't also match `.env.example`).

Then SSH in and extract it into the folder the subdomain expects
(`domains/layered-eg.com/public_html/layered-backend`, with Laravel's own
`public/` folder inside it — already created empty by cPanel in step 2):

```bash
ssh -p 65002 u987458845@145.223.105.33
BACKEND_DIR=~/domains/layered-eg.com/public_html/layered-backend
tar -xzf ~/backend.tar.gz -C "$BACKEND_DIR"
rm ~/backend.tar.gz
cd "$BACKEND_DIR"
```

Now lock down direct web access to everything except `public/` — this file sits
one level *above* the subdomain's own document root, so it only affects requests
arriving via the main domain (see the note in step 2):

```bash
cat > .htaccess << 'EOF'
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order allow,deny
    Deny from all
</IfModule>
EOF
```

## 4. Install dependencies and configure `.env`

This host's default `php`/`composer` on `PATH` resolve to PHP 8.2, but this app
needs 8.3+ (Laravel and Filament both declare that minimum). CloudLinux hosts
like this one keep every version side-by-side under `/opt/alt/phpNN/` — set
these aliases once per SSH session (re-run if you reconnect later):

```bash
alias php=/opt/alt/php85/usr/bin/php
alias composer='/opt/alt/php85/usr/bin/php /usr/local/bin/composer'
```

Then:

```bash
composer install --no-dev --optimize-autoloader
```

> If `composer` isn't found, try `php ~/composer.phar` — if there's no Composer at
> all on this host, tell me and I'll build `vendor/` locally instead and we'll
> upload it wholesale (it's pure-PHP, no compiled extensions, so that works fine
> too — just less convenient to update later).

```bash
cp .env.example .env
nano .env
```

Set these values (leave everything else as-is):

```
APP_NAME=Layered
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.layered-eg.com
FRONTEND_URL=https://layered-eg.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u987458845_layered      # whatever you named it in step 1
DB_USERNAME=u987458845_xxxxx        # from step 1
DB_PASSWORD=your-real-password      # from step 1

CORS_ALLOWED_ORIGINS=https://layered-eg.com,https://www.layered-eg.com

MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.titan.email
MAIL_PORT=465
MAIL_USERNAME=no-reply@layered-eg.com
MAIL_PASSWORD=the-mailbox-password
MAIL_FROM_ADDRESS=no-reply@layered-eg.com
MAIL_FROM_NAME=Layered
```

> `FRONTEND_URL` matters for the password-reset flow — it's what the reset
> link in the branded email points at. Without it, links fall back to
> `http://127.0.0.1:8123` (the local dev default) and won't work for real users.

> The `MAIL_*` block is what actually sends the password-reset email —
> without it (`MAIL_MAILER=log`, the default) resets "work" but the email
> just gets written to `storage/logs/laravel.log` instead of reaching
> anyone. Credentials are for the `no-reply@layered-eg.com` mailbox
> (Titan Mail, managed through hPanel → Emails). If port 465 gets blocked
> by the host's firewall, Titan's fallback is `MAIL_PORT=587` with
> `MAIL_SCHEME=smtp` (STARTTLS) instead of `smtps`.

`APP_DEBUG=false` matters — with it on, errors leak full stack traces
(file paths, queries) to anyone who hits a broken request.

```bash
php artisan key:generate --force
```

## 5. Migrate and seed real data

```bash
php artisan migrate --force
php artisan db:seed --class=ProductSeeder --force
php artisan admin:create you@layered-eg.com
```

`admin:create` prompts for a password interactively (hidden input, typed
twice to confirm) — use this instead of the seeder's placeholder admin
account, which only exists for local dev and uses the literal password
`password`.

## 6. Cache config for production, fix permissions

```bash
php artisan config:cache
php artisan route:cache
chmod -R 775 storage bootstrap/cache
```

> If you change `.env` later, run `php artisan config:cache` again —
> otherwise the old cached values stick around.

---

## 7. Package and upload the frontend

**First confirm the real path** — don't assume it mirrors the backend's:

```bash
ssh -p 65002 u987458845@145.223.105.33 "ls ~/domains/layered-eg.com/public_html"
```

If that lists something reasonable (or is empty), that's the target. If it
errors ("no such file or directory"), run `ls ~/domains/layered-eg.com/` and
`ls ~` to see what's actually there, and tell me what you find before
continuing — the frontend's real document root might be named differently.

If there's a placeholder/parking page already in that folder, clear it before
uploading.

> **Watch out**: `layered-backend/` (the whole Laravel app) also lives inside
> this same `public_html` folder, because of the per-domain layout forced in
> step 2. If you're clearing old content here, exclude `layered-backend` from
> whatever you delete/move — sweeping it up by accident (e.g. `mv public_html/*
> somewhere/`) takes down the live API until it's moved back.

From `d:\Layered` (repo root, not `backend/`). **Git Bash**:

```bash
cd /d/Layered
tar --exclude='backend' --exclude='tools' --exclude='.claude' --exclude='DEPLOYMENT.md' --exclude='CLAUDE.md' --exclude='CHANGELOG.md' --exclude='docs' --exclude='.git' --exclude='.gitignore' -czf /tmp/frontend.tar.gz .
scp -P 65002 /tmp/frontend.tar.gz u987458845@145.223.105.33:~/frontend.tar.gz
ssh -p 65002 u987458845@145.223.105.33 "tar -xzf ~/frontend.tar.gz -C ~/domains/layered-eg.com/public_html && rm ~/frontend.tar.gz"
```

**PowerShell** instead (note the `-i` key path — password auth doesn't work for
this account, learned the hard way in step 3):

```powershell
cd D:\Layered
tar --exclude='backend' --exclude='tools' --exclude='.claude' --exclude='DEPLOYMENT.md' --exclude='CLAUDE.md' --exclude='CHANGELOG.md' --exclude='docs' --exclude='.git' --exclude='.gitignore' -czf $env:TEMP\frontend.tar.gz .
scp -i $env:USERPROFILE\.ssh\layered_deploy -P 65002 $env:TEMP\frontend.tar.gz u987458845@145.223.105.33:~/frontend.tar.gz
ssh -i $env:USERPROFILE\.ssh\layered_deploy -p 65002 u987458845@145.223.105.33 "tar -xzf ~/frontend.tar.gz -C ~/domains/layered-eg.com/public_html && rm ~/frontend.tar.gz"
```

---

## 8. Verify

- `https://layered-eg.com` — storefront loads, menu renders (confirms the frontend
  can reach `https://api.layered-eg.com/api`)
- `https://api.layered-eg.com/api/products` — raw JSON, no debug/stack-trace output
- Register a real account and place a test order through the actual site
- `https://api.layered-eg.com/admin` — log in with the account from `admin:create`;
  confirm a non-admin account is denied

---

## Future updates

There's no CI/CD here — for now, updates go up via `scp`. Two patterns:

### A single file changed

Fastest and safest — upload it directly to its exact path. Example (from
PowerShell, `D:\Layered\backend`):

```powershell
scp -i $env:USERPROFILE\.ssh\layered_deploy -P 65002 app\Http\Controllers\ProductController.php u987458845@145.223.105.33:~/domains/layered-eg.com/public_html/layered-backend/app/Http/Controllers/ProductController.php
```

Swap the local/remote paths for whatever file actually changed — same relative
path on both ends.

### Multiple files / broader change

**Frontend** — first bump the `?v=` cache-buster on every CSS/JS link in
the `*.html` files (e.g. `?v=20261030` → today's date). Hostinger's CDN caches
`.css`/`.js` for up to 7 days (`max-age=604800`), so without a new `?v=`
visitors keep getting the old CSS/JS alongside the new HTML. From Git Bash:

```bash
sed -i -E 's#\?v=[0-9]+"#?v=YYYYMMDD"#g' *.html
```

Then re-run the tar+scp+extract from step 7 as-is. It only ever
contains frontend files (`backend/`, `tools/`, `.claude/` excluded), so it's
safe to run anytime and can't touch `layered-backend/`.

**Backend** — re-run the tar+scp+extract from step 3 (same exclusions:
`vendor/`, `.env`, `database/database.sqlite` — never overwrite those, they
hold live secrets/data). Then, only as needed:

```bash
# only if composer.json/composer.lock changed:
composer install --no-dev --optimize-autoloader

# only if there are new migrations:
php artisan migrate --force

# after ANY backend code change — stale cache = old behavior still running:
php artisan config:cache
php artisan route:cache
```

Remember the PHP alias from step 4 (`alias php=/opt/alt/php85/usr/bin/php` etc.)
doesn't persist across SSH sessions — re-set it each time you reconnect.

Worth setting up a real git repo + a `git pull`-based deploy once this is
stable, rather than re-tarring by hand each time.
