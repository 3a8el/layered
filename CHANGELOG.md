# Changelog

Shared log of changes to the Layered site. Everyone, and everyone's Claude Code,
adds an entry here for each piece of work, **newest at the top**. See "Working
together" in [CLAUDE.md](CLAUDE.md) for the format and rules.

`git log` has the full detail. This file is the quick "what did the other person
change, and is it live?" summary.

## Entries

## 2026-12-30 — Mohammad Alakel (site language follows the device; switch on phones)
- **First visit opens in the device's language**: Arabic if Arabic is the phone's
  or computer's first language, English otherwise. Choosing a language (the
  button, or `?lang=` in a link) is remembered and wins from then on (`js/i18n.js`).
- **Phones**: the "عربي" / "EN" header button is hidden, and the switch is the
  last link in the menu panel instead. **Every screen**: a switch in the footer
  next to Refunds and Privacy. Both are added by `js/nav.js`, so the pages'
  HTML is unchanged (`css/style.css`).
- Cache-buster bumped to `2026123001` on every page.
- Deployed: automatic on merge

## 2026-12-29 — Yara (the site in Arabic, right to left; 7 areas removed)
- **Goes on top of the 2026-12-28 entries below, so merge those first.**
- **Arabic version of the whole storefront**, with a "عربي" / "EN" button next to
  the menu button. The choice is remembered. Links can set it: `/?lang=ar`.
  English stays the default.
- How it works: the pages stay written once, in English, and `js/i18n.js` (in
  every page's `<head>`) swaps each text for its Arabic from `js/i18n-ar.js`,
  including what other scripts add later. **If you change an English text, change
  its key there too**, or it shows in English on the Arabic site. Texts with
  numbers, dates or prices are patterns in `js/i18n.js`. The wording was approved
  by Yara line by line.
- Layout: `<html dir="rtl">`, with the exceptions under "ARABIC" at the end of
  `css/style.css`. The menu panel and cart panel swap sides
  (`js/nav-menu.js`, `js/cart-panel.js`). The cart button keeps extra room beside
  it so the logo stays centered with the new button (`js/nav.js`).
- Fonts, both free to use (OFL) and hosted by us: Baloo Bhaijaan 2 for titles,
  Zain for text. They're added to the existing 'Brodaers', 'Sansilk' and
  'Montserrat' families for Arabic letters only.
- **Dashboard, Products: "Name in Arabic" and "Description in Arabic".** Empty =
  the English. Allergens are translated from the English field by themselves.
  `GET /api/products` has new `nameAr` and `descriptionAr` fields.
- **Order emails are in the customer's language.** `POST /api/orders` takes an
  optional `locale` (`en`/`ar`), saved on the order. Arabic texts are in
  `backend/lang/ar.json`, dates and times in `app/Support/Arabic.php`, and titles
  are pictures (`assets/images/email/title-ar-*.png`). The shop's own alert and
  the orders feed stay in English.
- **Product page: the size switch is gone.** The tabs in the menu are now the only
  place to choose a size. The page shows the servings as a tag again.
  (`js/product.js`, `js/products.js`, `css/style.css`)
- Checkout: Anfoushi, Attarin, Bacos, Bahary, Mansheya, Raml Station and Ras El
  Tin are no longer in the list, by choice. 25 areas are left.
- **New migration** `2026_12_29_170000_add_arabic_to_products_and_orders`: adds
  the columns and fills in the Arabic for the 8 current products. It finds them by
  slug, so it needs the `dulce` rename from 2026-12-28 to have run. No new `.env` keys.
- New tests: `backend/tests/Feature/ArabicTest.php`.
- Cache-buster bumped to `?v=2026122902` on all pages.
- Not checked: real mail apps, a real iPhone.
- Deployed: automatic on merge

## 2026-12-28 — Yara (full round on the site: emails, areas, refunds page, fixes)
- **Slugs: `dolce` → `dulce`, `mini-dolce` → `mini-dulce`.** Old links and
  saved carts still work (`RENAMED_PRODUCTS` in `js/cart.js`). The orders feed
  uses the new slugs. Image file names keep "dolce", since products point to them.
- **Product text, changed by migration** so it goes out with the slugs:
  "Créme" → "Crème", and allergens now include eggs (in every biscuit) and
  sesame for halawa (tahini). Only the old standard line is replaced. The line
  on the product page is smaller and no longer bold.
- **New emails:** the customer gets one when an order is switched to Cancelled,
  and the shop gets one for every new website order. The shop's address is set
  with the new "Order alerts" button on the Orders page.
  (`app/Mail/OrderCancelledMail.php`, `app/Mail/NewOrderAlertMail.php`)
- **All emails use the site's fonts.** Titles are pictures of the text in
  Brodaers, since Gmail ignores custom fonts (`emails/title.blade.php`,
  `assets/images/email/`). The rest is Montserrat where the mail app allows it.
  Emails also fit phone screens now; they were 600px wide.
- **"Keep me in the loop" is saved** now, as "Wants updates" on the Users page.
- **New page: `/policies`** (refunds + privacy), linked from every footer and
  from checkout. (`policies.html`)
- **Cart:** in a cart taller than the screen, the bar with the total and
  Proceed to Checkout slides in on the first scroll and stays. Lines show price
  x quantity. (`js/cart-panel.js`)
- The cart button did nothing on checkout and the pages after it. It and "back
  to cart" now open the cart. (`js/nav.js`, `checkout.html`)
- Checkout: 32 areas (Miami is out, by choice), a phone number check that also
  takes Arabic digits, and 16px fields on phones so iPhones don't zoom in.
- Tablets: the product page was wider than the screen, with the + button cut
  off (since the size switch went live). It fits now. (`css/style.css`)
- Every price reads "EGP 1,960" through one function, `formatPrice()`.
- Share picture and description, and a browser tab icon, on every page.
- **Two new migrations** (`..._230000_rename_dolce...`, `..._231000_add_wants_updates...`).
  Both run by themselves on deploy. No new `.env` keys.
- New tests: `backend/tests/Feature/OrderEmailsTest.php`.
- Cache-buster bumped to `?v=2026122808` on all pages.
- Deployed: automatic on merge

## 2026-12-28 — Yara (number available per product, sells out by itself)
- **Dashboard, Products page: new "Available" box.** Every order takes from the
  number; at 0 the product turns "Out of stock" by itself, and refilling it
  puts it back on sale. Cancelling an order, or deleting one that hasn't gone
  out, gives its trays back. Empty = no limit, which is how everything starts.
  (`Product.php`, `OrderItem.php`, `Order.php`, `ProductsTable.php`,
  `ProductForm.php`, `EditProduct.php`)
- `POST /api/orders` refuses more than are left, with the products locked so
  two people can't both buy the last one. Orders added in the dashboard count
  too, but aren't refused. (`OrderController.php`)
- `GET /api/products` has a new `stock` field (null = not counted). The shop
  stops at that number and shows "Only 2 left". (`js/products.js`,
  `js/cart-panel.js`, `css/style.css`)
- **One new migration**, `2026_12_28_210000_add_stock_to_products_table`: adds
  `products.stock` and `order_items.stock_taken`. It only adds columns, and
  runs by itself on deploy.
- New tests: `backend/tests/Feature/ProductStockTest.php`.
- Cache-buster bumped to `?v=2026122806` on all pages.
- Deployed: automatic on merge

## 2026-12-28 — Yara (delivery times in the dashboard, checkout calendar icon)
- **Dashboard, Orders page: two new buttons.** "Mark a time full" closes times
  on one day (and shows how many orders each already has). "Delivery times"
  edits the list offered every day: rename, add, reorder or switch off.
  (`backend/app/Filament/Resources/Orders/Pages/ListOrders.php`,
  `backend/app/Models/Setting.php`)
- Checkout shows full times greyed out as "(full)", and skips a day whose times
  are all full. `POST /api/orders` rejects a time that's full or off, so a page
  left open can't order it. (`js/checkout.js`, `js/cart.js`,
  `js/custom-select.js`, `OrderController.php`)
- `GET /api/kitchen` has two new fields: `deliveryTimes` and `fullTimes`.
  Everything is saved in the existing `settings` table. **No migration, no new
  `.env` keys.** Until someone edits the times, the same four are offered.
- Checkout's date field has a calendar icon on desktop and phone, and tapping
  anywhere in the field opens the calendar. (`css/style.css`)
- A mini's page is titled "Mini Halawa" instead of the tray's name.
  (`js/product.js`)
- New tests: `backend/tests/Feature/DeliveryTimesTest.php`.
- Cache-buster bumped to `?v=2026122805` on all pages.
- Deployed: automatic on merge

## 2026-12-28 — Yara (Our Story and FAQs rebuilt to match Figma)
- **Our Story:** polaroids, tilts, type sizes, colours, spacing, the delivery
  ribbon and "The Way We Do It!" now follow Figma on desktop and phone. Both
  use the 3D Mama and Lala; the line drawings in the phone design are old.
  Two of Lala's sentences updated to the Figma copy. (`our-story.html`, `css/style.css`)
- **FAQs:** every paper, tape, pin and text sits at its Figma position and
  angle. Phones follow the phone design, tablets show two notes a row.
  "Where do you deliver?" now comes before "Can I change or cancel?".
  The payment answer stays InstaPay + 50% deposit; the Cash on Delivery text
  in Figma is out of date. (`faqs.html`, `css/style.css`)
- **Animations are untouched** (`js/our-story.js` not edited): ribbon, badge
  flicker, rotating "Sprinkles of love", hearts, button press.
- Phone footer on all pages: centered, smaller moving logo, as in Figma.
- New sharp images exported from Figma: `assets/images/story-*.webp` and
  `faq-*.webp`. The old PNGs are no longer used by these two pages.
- Cache-buster bumped to `?v=2026122804` on all pages. No backend changes.
- Deployed: automatic on merge

## 2026-12-28 — Yara (size tabs back on the menu, sharper mobile logo)
- **The Full Table / The Minis tabs are back above the menu**, replacing the
  size switch on every card, which was confusing. Cards show one size each.
  The chosen tab is remembered for the visit, so going back from a mini's page
  opens The Minis again. The switch stays on the product page.
  (`index.html`, `js/products.js`, `js/product.js`, `css/style.css`)
- "You will also drool over" cards on desktop: the photo and tags now fill the
  card, and the price sits on the left, as in Figma. (`css/style.css`)
- Mobile navbar logo is now an SVG. The old PNG was 42x38 px, so it looked
  blurry on phones. (`assets/icons/layered-icon-light.svg`, all pages)
- More space between long descriptions and the tags on menu cards.
- Dashboard: updated the hint under a product's Size field.
  (`backend/app/Filament/Resources/Products/Schemas/ProductForm.php`)
- Cache-buster bumped to `?v=2026122803` on all pages. No migrations.
- Deployed: automatic on merge

## 2026-12-28 — Mohammad Alakel (welcome for Yara; cursor hello)
- `CLAUDE.md`: Yara's Claude greets her and walks her through her first edit
  when she has no changelog entries yet.
- Admin dashboard: a small Figma-style cursor labeled with the other person's
  name shakes in to say hello once per browser session. Matched by admin
  account ID (not email; the repo is public) in `config/cursor_greeting.php`.
  Customers and the login page never see it. To change who sees what, edit
  that file. (`backend/config/cursor_greeting.php`,
  `backend/resources/views/filament/cursor-greeting.blade.php`,
  `backend/app/Providers/Filament/AdminPanelProvider.php`)
- No migrations, no `.env` changes. Deployed: automatic on push.

## 2026-12-28 — Yara (mini size switch, free delivery on 2 minis, 9 PM cut-off)
- **Size switch:** each flavor's page now switches between The Full Table and
  The Mini (photo, price, text and related cards change with it). It replaces
  the size tabs on the home menu, which shows one card per flavor again.
  (`js/product.js`, `js/products.js`, `product.html`, `index.html`, `css/style.css`)
- Menu cards have the same switch, so either size can be added to the cart from
  the menu. Photo, price, stock badge and qty buttons follow the chosen size.
  Cards start on the tray, or on the mini if the tray is sold out.
- A mini is paired with its tray by slug: `mini-` + the tray's slug, so
  `mini-creme`, `mini-halawa`, `mini-dolce`, `mini-pistachio`. No switch shows
  until the mini exists and is active.
- Trays show at most two photos, minis one.
- **Free delivery on 2+ minis.** Orders of minis only: any tray in the cart, or
  North Coast, pays the normal fee. The rule is in `Order::shippingFeeFor()`
  and mirrored in `hasFreeDelivery()` in `js/cart.js`. Change both together.
  (`backend/app/Models/Order.php`, `OrderController.php`, `js/cart.js`, `js/checkout.js`)
- **North Coast is off for the winter:** removed from the checkout neighborhoods.
  Its fee is still in the code for past orders and next summer. (`checkout.html`)
- Cart: "One's lonely" / "Full bag" offer, and a larger cart panel, from Figma.
  Checkout shows "free, on mama" and the deposit amount in EGP. The Shipping
  Fees row now also updates for North Coast; it always said EGP 50 before.
  (`js/cart-panel.js`, `checkout.html`)
- Confirmation email: free delivery line, and minis no longer say "The Full
  Table". Orders feed: mini flavor names. Dashboard: "Menu tab" is now "Size".
- Last order is 9:00 PM in the footer, email and cart timer. Email Us goes to
  hello@layered-eg.com (the old address's domain doesn't exist). The FAQ no
  longer offers Cash on Delivery, which checkout doesn't have.
- Tests for the delivery rule: `backend/tests/Feature/FreeMiniDeliveryTest.php`.
- Cache-buster bumped to `?v=2026122802` on all pages. No migrations.
- **When this goes live, in the dashboard:** set "Last order time" to 9:00 PM on
  every product, and add or activate the four minis.
- Deployed: automatic on merge

## 2026-12-28 — Mohammad Alakel (Yara can edit; automatic deploys)
- **Automatic deploys:** every push to `main` now deploys through a GitHub
  Action (backend → composer if `composer.lock` changed → migrations → caches →
  storefront → smoke test). It never deletes server files or touches
  `.env`/`storage/`/`vendor/`. A manual run from the Actions tab is a dry run
  by default. Uses its own SSH key (comment `layered-github-actions-deploy`
  in the server's `authorized_keys`) and repo secrets `DEPLOY_*`.
  (`.github/workflows/deploy.yml`)
- Before switching on, a dry run of the same rules on the server showed 29
  files differing only by line endings (CRLF vs LF), with no content
  differences. The first run rewrites them with the repo's line endings.
- `CLAUDE.md`: who's who (Mohammad = developer/approver, Yara = shop owner),
  a "Working for Yara" section (always a branch + pull request, never deploy,
  point her to the admin dashboard for content), and a rewritten deploy
  section. `main` = live.
- Active since 2026-12-28: secrets added, `main` protected by a ruleset (pull request + 1 approval; repo admin can bypass). First automatic run (46d634a) succeeded, with all steps green.

## 2026-12-28 — Mohammad Alakel (menu size tabs)
- Menu page: new tab bar under "All Goodies" to switch between **The Full
  Table** (large trays) and **The Minis** (small trays). Each tab shows a
  thumbnail and "from EGP …", taken from the cheapest product in that size, or
  "coming soon" when there are none. The Minis tab shows a "coming soon" note
  until minis are added. On phones (≤480px) the tabs are text-only and
  centered (no picture, no price), 72px tall with 16px corners.
  (`index.html`, `css/style.css`, `js/products.js`,
  `assets/images/menu-tab-full-table.png`, `assets/images/menu-tab-minis.png`)
- Products now have a size (`full` / `mini`), set in the dashboard as "Menu
  tab". Existing products default to `full`. The products API returns `size`.
  (new migration `2026_12_28_120000_add_size_to_products_table.php`,
  `backend/app/Models/Product.php`, `ProductController.php`, `ProductForm.php`)
- Cache-buster bumped to `?v=2026122801` on all pages.
- **Deploy needs:** `php artisan migrate --force`, then `config:cache` + `route:cache`.
- Deployed: yes, 2026-12-28 (frontend + backend + migration, commit 32e36dd)

## 2026-11-29 — Mohammad Alakel (orders feed for the owner's tracker)
- New private `GET /api/orders-feed` lists recent website orders in the format
  of the owner's Claude order-tracker artifact, so the owner's Claude can copy
  new orders in. Protected by `ORDERS_FEED_TOKEN` (Bearer header or `?key=`).
  The feed is off until that's set.
  (`backend/app/Http/Controllers/OrdersFeedController.php`, `backend/routes/api.php`,
  `backend/config/services.php`, `backend/.env.example`)
- Orders now store the name typed at checkout (`delivery_name`), filled in for
  existing orders from the customer record. Shown in the dashboard order form.
  (new migration `2026_11_29_120000_add_delivery_name_to_orders_table.php`,
  `backend/app/Models/Order.php`, `OrderController.php`, `OrderForm.php`)
- Setup + owner instructions: `docs/order-tracker-sync.md`. `docs/` is
  excluded from the frontend deploy. (`DEPLOYMENT.md`, `CLAUDE.md`)
- **Deploy needs:** `php artisan migrate --force`, `ORDERS_FEED_TOKEN` in the
  server `.env`, then `config:cache` + `route:cache`.
- Deployed: yes, 2026-11-29 (code + migration). `ORDERS_FEED_TOKEN` set on the server the same day; feed is live. Sync instructions now also skip orders already typed into the tracker by hand (matched by order number).

## 2026-11-29 — Mohammad Alakel (guest checkout)
- Customer sign-in/accounts switched off on the storefront. The nav menu has no
  Sign In/profile row, `/profile` redirects home, and the "View My Order" button
  is gone from the confirmation email. Controlled by `CUSTOMER_ACCOUNTS_ENABLED`
  in `js/auth.js`. The API's auth routes are still there.
  (`js/auth.js`, `js/nav-menu.js`, `js/profile.js`, `backend/app/Mail/OrderConfirmationMail.php`,
  `backend/resources/views/emails/order-confirmation.blade.php`)
- Checkout no longer needs sign-in. `POST /api/orders` is public (5/min per IP)
  and creates the customer record from the checkout name/email/phone, or adds
  the order to the existing customer with that email without changing their
  details. Removed the saved-address picker and the "Save this information"
  checkbox. Orders now also store floor/apartment in the delivery address.
  (`backend/app/Http/Controllers/OrderController.php`, `backend/routes/api.php`,
  `backend/app/Providers/AppServiceProvider.php`, `js/checkout.js`, `checkout.html`)
- Cache-buster bumped to `?v=2026112901` on all pages.
- No migrations. Backend deploy needs `config:cache` + `route:cache` (routes changed).
- Deployed: yes, 2026-11-29 (frontend + backend, commit adaa5a7)

## 2026-11-29 — Mohammad Alakel
- Added `CLAUDE.md` (project guide + collaboration rules) and this changelog,
  ahead of inviting a second editor. (`CLAUDE.md`, `CHANGELOG.md`)
- Stopped tracking `.claude/settings.local.json`, which is personal per machine.
  (`.gitignore`)
- Deployed: no (docs only)

## Before 2026-11-29 — summary of earlier work
- 2026-11-14: Nav menu closes on link click, page overlay; moved to the new
  Hostinger server (see DEPLOYMENT.md header). Deployed.
- 2026-11-12: "Few left" badge, per-product out-of-stock, kitchen-full notice,
  `?v=` cache-busting on all assets.
- 2026-08-18: Admins separated from customers; full order/admin management in
  the dashboard; checkout validation fixes.
- 2026-07: Product image galleries + dashboard uploads, North Coast shipping fee,
  InstaPay link/QR, nav/footer/cart animations, Our Story page, mobile fixes.
