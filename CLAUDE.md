# Layered — project guide for Claude Code

Layered is a small dessert shop's website. It has a static storefront, a Laravel
API and an admin dashboard. **More than one person edits this repo, each with
their own Claude Code.** Before changing anything, read and follow
"Working together" below. It is how nobody's edits get lost.

- Live storefront: https://layered-eg.com
- Live API: https://api.layered-eg.com/api
- Admin dashboard: https://api.layered-eg.com/admin
- GitHub: https://github.com/3a8el/layered (branch `main`)

**Who edits this repo**
- **Mohammad** (GitHub `3a8el`): developer and repo owner. Reviews and
  approves everyone else's changes.
- **Yara**: the shop owner. She isn't a developer and works through Claude
  Code. If you're working for her, follow "Working for Yara" below.
- Anyone else: follow "Working for Yara" too (always a pull request).

**Anything merged into `main` goes live automatically** (see "Deploying").
`main` is the live site.

---

## Working for Yara (or anyone other than Mohammad)

You can tell from `git config user.name`, the GitHub account, or simply by
asking. Yara is not technical, so explain things in plain language and avoid
jargon.

**Yara's first session: welcome her.** If [CHANGELOG.md](CHANGELOG.md) has no
entry by Yara yet, this is her first time. Before anything else, greet her
warmly by name and say that Mohammad set this up so she can change her own
site. Reassure her that she can't break anything: every change waits for
Mohammad's approval before it goes live, and any change can be undone. Then
offer to walk her through a small first edit together, one step at a time,
explaining what you're doing as you go. Keep it short and friendly, not a
lecture. After her first change is logged, skip this welcome.

1. **Never commit to `main` or push to it.** Start each change on a new
   branch: `yara/<short-description>` (for example `yara/new-faq-question`).
2. Make the change, check it (see "Checking your work" below), then commit
   with a clear message and a CHANGELOG entry, as in section 3 below.
3. Push the branch and **open a pull request** to `main`. Write its
   description for Mohammad, who reviews it: what changed and why, which
   pages are affected, how you checked it, and anything risky.
4. Tell Yara in plain words what you changed, that it's waiting for
   Mohammad's approval, and that it goes live automatically once he approves.
   Give her the pull request link.
5. **Never deploy or touch the server.** No SSH, no `.env`, no production
   database, no running migrations against production. The deploy happens by
   itself after approval.
6. If she asks for something in the admin dashboard (prices, stock, "sold
   out", "few left", the kitchen-full date, adding or editing products or
   photos), don't change code. Tell her she can do it herself at
   https://api.layered-eg.com/admin, and walk her through it.
7. Backend changes (anything under `backend/`, especially new migrations)
   need extra care. Say so clearly in the pull request.

**Checking your work.** Read your diff back before committing. For visual
changes, look at the page at desktop and phone widths if your environment can
show it. If you can't check something, say so in the pull request rather than
guessing.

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
Mohammad's sessions push straight to `main`, which deploys it (see section 5):
```
git pull --rebase origin main
git push origin main
```
Everyone else pushes their branch and opens a pull request instead (see
"Working for Yara").
If the rebase hits a conflict, resolve it by keeping **both** sides' intent. In
`CHANGELOG.md`, keep both entries, newest first. Never resolve a conflict by
taking one side wholesale without reading the other. If unsure, stop and ask
the user.

Unpushed work is invisible to the other person. Push before ending the session.

### 5. Deploying: automatic
Every push to `main` (except changes that only touch `*.md` or `docs/`) runs
the GitHub Action [.github/workflows/deploy.yml](.github/workflows/deploy.yml).
It uploads changed backend files, runs `composer install` if `composer.lock`
changed, runs migrations, refreshes the config/route caches, uploads changed
storefront files, and checks the API responds. It never deletes files on the
server and never touches `.env`, `storage/` or `vendor/`.

So:
- **Pushing or merging to `main` means going live.** Only do it when the
  change is ready. Others use pull requests (see "Working for Yara").
- After a push, check the run in the repo's **Actions** tab. A red ❌ means
  the deploy stopped partway. Read the log and fix it, or tell the user.
- In the CHANGELOG entry write "Deployed: automatic on merge" (or the date
  you saw it succeed).
- Manual deploys ([DEPLOYMENT.md](DEPLOYMENT.md)) are now only a fallback,
  for example if the Action is broken. A manual run of the Action from the
  Actions tab is a dry run by default. It lists what would change.

---

## Project layout

```
/                      Static storefront (plain HTML/CSS/JS, no build step)
  index.html           Home / menu
  product.html         Single product page (reads ?slug=…)
  checkout.html        Checkout
  order-confirmation.html
  profile.html         Account, addresses, past orders
  our-story.html, faqs.html, policies.html, reset-password.html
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
.github/workflows/     deploy.yml: automatic deploy on every push to main
DEPLOYMENT.md          Server details and the manual (fallback) deploy procedure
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
- **Stock**: `products.stock` is how many can still be ordered (null = not
  counted). Orders take from it and cancelled ones give back; at 0 the product
  turns out of stock by itself. See `Product::booted()` and `OrderItem`.
- **Kitchen availability**: `Setting::kitchenAvailableFrom()` is a site-wide
  "kitchen is full until…" date, exposed at `GET /api/kitchen`.
- **Delivery times**: the list offered every day and the ones marked full on a
  given day are settings too, edited from the Orders page in the dashboard and
  exposed at `GET /api/kitchen`.
- **Emails**: customers get one when they order and one when the order is
  switched to Cancelled (`Order::booted()`). The shop gets one per website order,
  at `Setting::orderAlertEmail()`, edited from the Orders page.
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
