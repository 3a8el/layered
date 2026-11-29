# Website orders → owner's order tracker

The shop owner tracks orders and money in a Claude artifact (the "order
tracker"). Website orders can be copied into it automatically, so nobody has
to retype them.

**How it works**

1. The website has a private link, the **orders feed**, that lists recent
   website orders. It only works with a secret key.
2. On the owner's Claude account, Claude reads that feed and adds any website
   order the tracker doesn't have yet, marked 🌐 website · awaiting deposit ·
   preparing.
3. From then on the order belongs to the tracker. The sync **never changes or
   deletes** an order that's already there, so payment, delivery and driver
   updates made in the tracker are safe.

Running the sync twice is harmless, because each website order always gets
the same id in the tracker (`web-LYR-…`). Orders the owner already typed in by
hand are recognised by their website order number and skipped.

---

## Part A — website setup (developer, once)

1. Make a long random key, for example in PowerShell:
   `[guid]::NewGuid().ToString('N') + [guid]::NewGuid().ToString('N')`
2. On the server, add it to `layered-backend/.env`:
   `ORDERS_FEED_TOKEN=<the key>`
   then run `php artisan config:cache`.
   Never commit the key to git or paste it into this file.
3. Check it works. Open this in a browser and you should get a list of orders
   (maybe empty), not an error:
   `https://api.layered-eg.com/api/orders-feed?key=<the key>`
4. Send the key to the owner privately (not in a group chat).

To revoke access, change or delete `ORDERS_FEED_TOKEN` and run
`php artisan config:cache` again. Without a key set, the feed doesn't exist at all.

---

## Part B — the owner's side

### Sync on request (works today)

In a Claude chat on the owner's account, paste the instructions below and
fill in the two blanks. Saving them in a Claude **Project's instructions**
means you only have to say "sync website orders" next time.

```
When I say "sync website orders":

1. Open this link with your web fetch tool and read the JSON:
   https://api.layered-eg.com/api/orders-feed?key=<SECRET KEY>
   (It lists website orders created in the last 14 days. To go further back,
   add &since=YYYY-MM-DD to the link.)

2. My order tracker is this artifact: <TRACKER LINK>
   Its orders live in the database collection "orders". Each order in the
   feed has a "tracker" object. Its "id" is the document id to use
   (orders/<id>).

3. First read all existing orders in the tracker. Then, for each order in
   the feed:
   - If orders/<id> already exists, skip it.
   - If any existing order has the same website order number in its
     "orderNo" field (compare ignoring a leading "#", so "LYR-111015" and
     "#LYR-111015" match), skip it. It was entered by hand.
   - Never change, overwrite or delete an existing order.
   - If it doesn't exist and the feed's "status" is "cancelled", skip it.
   - Otherwise create orders/<id> with exactly the fields of the "tracker"
     object, unchanged.

4. Tell me how many orders you added (name, delivery date, flavors) and
   show any "notes" (for example a North Coast delivery fee different
   from 50 EGP).
```

### Sync on a schedule (optional)

If the owner's Claude plan supports scheduled tasks, the same instructions can
run on a schedule, for example every hour from 9am to 10pm. Try one scheduled
run first and check the tracker. If a scheduled run can't write to the
tracker, stay with "sync on request".

---

## Things to know

- **North Coast delivery:** the tracker always counts a 50 EGP delivery fee,
  but the website charges 250 for North Coast. Those orders arrive with a note
  saying so. The tracker's own totals will be 200 EGP short for them until the
  tracker learns about the higher fee.
- **Prices** come from the website at the time of the order, so they can
  differ from the tracker's default flavor prices. The website price is what
  the customer was charged.
- **Driver** defaults to "Muhammad". Change it in the tracker as usual.
- **Cancelled on the website after syncing:** the tracker isn't updated.
  Cancel it in the tracker too.
- **Address:** street, building and floor/apartment arrive together in one
  line.
- The key is in the link, so treat the whole link like a password.
