# Deploying Layered to production

Target: cPanel shared hosting at `145.223.105.33`, SSH port `65002`, user `u987458845`.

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

From `d:\Layered\backend` in your own terminal:

```bash
cd /d/Layered/backend
tar --exclude='vendor' --exclude='.env' --exclude='database/database.sqlite' -czf /tmp/backend.tar.gz .
scp -P 65002 /tmp/backend.tar.gz u987458845@145.223.105.33:~/backend.tar.gz
```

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

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u987458845_layered      # whatever you named it in step 1
DB_USERNAME=u987458845_xxxxx        # from step 1
DB_PASSWORD=your-real-password      # from step 1

CORS_ALLOWED_ORIGINS=https://layered-eg.com,https://www.layered-eg.com
```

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

From `d:\Layered` (repo root, not `backend/`):

```bash
cd /d/Layered
tar --exclude='backend' --exclude='tools' --exclude='.claude' --exclude='DEPLOYMENT.md' -czf /tmp/frontend.tar.gz .
scp -P 65002 /tmp/frontend.tar.gz u987458845@145.223.105.33:~/frontend.tar.gz
ssh -p 65002 u987458845@145.223.105.33 "tar -xzf ~/frontend.tar.gz -C ~/domains/layered-eg.com/public_html && rm ~/frontend.tar.gz"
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

There's no CI/CD here — for now, repeat steps 3–6 (backend) or step 7 (frontend)
for any future change. Worth setting up a git repo + a simpler `git pull` deploy
flow once this is stable, rather than re-tarring the whole app every time.
