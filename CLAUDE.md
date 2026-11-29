# Layered — project guide for Claude Code

Layered is a small dessert shop's website. It has a static storefront, a Laravel
API and an admin dashboard. **More than one person edits this repo, each with
their own Claude Code.** Before changing anything, read and follow
"Working together" below. It is how nobody's edits get lost.

- Live storefront: https://layered-eg.com
- Live API: https://api.layered-eg.com/api
- Admin dashboard: https://api.layered-eg.com/admin
- GitHub: https://github.com/3a8el/layered (branch `main`)

---

## Working together (read this first, every session)

### 1. Start of every session: sync
```
git pull --rebase origin main
```
Then read the top of [CHANGELOG.md](CHANGELOG.md) to see what the other person
changed recently. If `git status` shows uncommitted changes you didn't make, stop
and ask the user about them. Don't discard or overwrite them.

### 2. While working
- Keep changes small and focused, and commit as you go. Don't build up a day's
  worth of edits in one commit.
- Don't reformat, reorder or "clean up" code you weren't asked to touch. Large
  incidental diffs (re-indenting `css/style.css`, for example) cause merge
  conflicts for the other person.
- Never `git push --force`, `git reset --hard` on shared history, or rewrite
  commits that are already on GitHub.

### 3. Every change gets logged, in two places
**a) The commit message.** Start it with a short summary line in the imperative
("Add …", "Fix …"), then a blank line, then what changed and why. Name the
person: the commit author comes from `git config user.name`. Make sure it's set
to the person's real name before the first commit.

**b) An entry in [CHANGELOG.md](CHANGELOG.md).** Add it at the top, under
"Entries", in the same commit as the change:
```
## YYYY-MM-DD — <person's name>
- <what changed, in plain language> (`file/path`, `other/file`)
- Deployed: yes / no / frontend only / backend only
```
If several commits on the same day belong to one task, put them in one entry.
Also note anything the other person needs to know, such as new migrations,
new `.env` keys, a changed API response shape, or a cache-buster bump.

### 4. Finish: push
```
git pull --rebase origin main
git push origin main
```
If the rebase hits a conflict, resolve it by keeping **both** sides' intent. In
`CHANGELOG.md`, keep both entries, newest first. Never resolve a conflict by
taking one side wholesale without reading the other. If unsure, stop and ask
the user.

Unpushed work is invisible to the other person. Push before ending the session.

### 5. Deploying: be careful
Deploys are manual uploads (see [DEPLOYMENT.md](DEPLOYMENT.md)). The frontend
upload **overwrites every storefront file on the server** with your local copy.
Deploying from an out-of-date checkout silently reverts the other person's live
changes. Before any deploy:
1. `git pull --rebase origin main`, and push your own commits.
2. `git status` must be clean (everything committed).
3. Only deploy when the user explicitly asks.
4. Afterwards, record it in that day's CHANGELOG entry ("Deployed: …"), then
   commit and push.

---

## Project layout

```
/                      Static storefront (plain HTML/CSS/JS, no build step)
  index.html           Home / menu
  product.html         Single product page (reads ?slug=…)
  checkout.html        Checkout
  order-confirmation.html
  profile.html         Account, addresses, past orders
  our-story.html, faqs.html, reset-password.html
  css/style.css        ALL storefront styles (one large file)
  js/                  One script per concern; see below
  assets/icons, assets/images, fonts/
  .htaccess            Clean URLs on the server: /faqs → faqs.html
backend/               Laravel 13 + Filament 5 (PHP ^8.3)
  app/Http/Controllers API controllers (Products, Orders, Auth, Kitchen, …)
  app/Filament/        Admin dashboard (Products, Orders, Users, Admins)
  app/Models/          Product, Order, OrderItem, User, Address, Admin, Setting
  routes/api.php       All API routes
  database/migrations  Schema history; always add a new migration, never edit an old one
  resources/views/emails  Branded order-confirmation / password-reset emails
tools/                 Bundled Windows PHP + Composer for local dev (not deployed)
docs/                  Guides (not deployed), e.g. order-tracker-sync.md
DEPLOYMENT.md          Server details and the full deploy procedure
CHANGELOG.md           Shared human-readable log of changes (see above)
```

### Frontend scripts (`js/`)
- `api.js` is the fetch wrapper. It picks the API automatically: when the page is
  served from `127.0.0.1`/`localhost` it calls `http://127.0.0.1:8000/api`;
  anywhere else it calls production. Opening the site locally therefore hits the
  **local** backend, which has to be running.
- `auth.js` handles login, register and the token in `localStorage`.
- `cart.js` holds cart state; `cart-panel.js` is the slide-out cart UI.
- `products.js` and `main.js` handle the home page menu and animations (GSAP +
  ScrollTrigger from cdnjs).
- `product.js`, `checkout.js`, `profile.js`, `order-confirmation.js`,
  `our-story.js` and `reset-password.js` each serve the page they're named after.
- `nav.js` and `nav-menu.js` run the header and dropdown menu.
- `custom-select.js` provides the styled dropdowns.

### Backend concepts
- **Customers** are `users` and authenticate with Sanctum bearer tokens.
  **Admins** are a separate `admins` table and log in to `/admin` (Filament).
  Create one with `php artisan admin:create email@example.com`.
- **Products** have `is_active`, `is_out_of_stock` and `is_few_left` (the "Few
  left" badge) plus an `images` gallery. Products are managed in the dashboard,
  so **live product data is in the production database, not in git.**
  `ProductSeeder` is only the initial catalog.
- **Kitchen availability**: `Setting::kitchenAvailableFrom()` is a site-wide
  "kitchen is full until…" date, exposed at `GET /api/kitchen`.
- Settings are a simple key/value table (`App\Models\Setting`).
- **Guest checkout:** customer sign-in is off on the storefront
  (`CUSTOMER_ACCOUNTS_ENABLED` in `js/auth.js`). `POST /api/orders` is public
  and creates or reuses the customer record by email.
- **Owner's order tracker:** `GET /api/orders-feed` (`OrdersFeedController`,
  secret `ORDERS_FEED_TOKEN`) gives website orders in the format of the owner's
  Claude order-tracker artifact. The owner's Claude copies them in. If you
  change order fields or product slugs, check `trackerRecord()` still matches.
  See [docs/order-tracker-sync.md](docs/order-tracker-sync.md).

---

## Local development (Windows)

`tools/` bundles PHP 8.5 and Composer. The `.cmd` wrappers hardcode the path
`D:\Layered\…`. If the repo is cloned anywhere else, edit `tools/artisan.cmd`
and `tools/composer.cmd` locally (don't commit that change), or run
`tools\php\php.exe -c tools\php\php.ini backend\artisan …` directly. On macOS or
Linux, install PHP 8.3+ and Composer yourself and ignore `tools/`.

First-time setup:
```
cd backend
..\tools\composer.cmd install
copy .env.example .env
..\tools\artisan.cmd key:generate
type nul > database\database.sqlite
..\tools\artisan.cmd migrate --seed
..\tools\artisan.cmd admin:create you@example.com
```
Run it:
```
..\tools\artisan.cmd serve          # API + dashboard on http://127.0.0.1:8000
```
Serve the storefront from the repo root on `127.0.0.1` (any static server, for
example port 8123, which `FRONTEND_URL` expects). Local email goes to
`backend/storage/logs/laravel.log` (`MAIL_MAILER=log`).

Clean links like `href="faqs"` depend on `.htaccess`. A plain static server
won't resolve them, so open `faqs.html` etc. directly when testing locally.

Never commit `backend/.env`, `backend/database/database.sqlite`, or any
password, API key or server credential.

---

## Conventions and gotchas
- **Cache-busting:** every CSS/JS link in the `*.html` files carries
  `?v=YYYYMMDDNN`. When CSS or JS changes, bump it on **every** page to the
  same new value. Otherwise the hosting CDN serves the old file for up to 7 days.
- **Styling:** all storefront CSS lives in `css/style.css`. Add to the relevant
  section instead of creating new stylesheets. Check mobile widths. Much of the
  history is mobile layout fixes.
- **Animations** use GSAP. Keep them subtle, with no overshoot or bounce (this
  was removed deliberately in several places).
- **Migrations:** always add a new migration; never edit one that has already
  run. Note new migrations in the CHANGELOG entry, because production has to run
  `php artisan migrate --force` on deploy.
- **Backend deploys** need `php artisan config:cache && php artisan route:cache`
  on the server afterwards. See DEPLOYMENT.md "Future updates".
- `.claude/settings.local.json` is personal per machine and is gitignored.
  Don't commit it.
