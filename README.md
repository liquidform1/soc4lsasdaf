# BoostPanel: an SMM reseller site built on the SMMTurk API

A complete social media boosting website. Customers sign up, add funds, and order
followers, likes, views and so on. Every order goes to SMMTurk automatically, and you keep the markup.

**Requirements:** PHP 8.1 or newer with the `pdo_sqlite` and `curl` extensions. Nearly every shared host
(Hostinger, Namecheap, cPanel hosts) has both. You don't need a MySQL database, because the site
stores everything in one SQLite file.

## Setup (about 5 minutes)

1. **Upload** all files to your hosting's web root (e.g. `public_html/`), or to a sub-folder.
2. **Edit `config.php`:**
   - `api_key`: your SMMTurk API key (SMMTurk → Account → API).
   - `api_url`: leave it as `https://smmturk.org/api/v2` unless SMMTurk's API page shows a different URL.
   - `site_name`, `currency`, `default_markup` (1.35 = you charge 35% above SMMTurk).
   - `cron_key`: change this to a random string.
   - `admin_email`: your Google email. `google_client_id` and `google_client_secret`: see "Sign in with Google" below.
3. Make sure the **`data/` folder is writable** by PHP (permissions 755 or 775).
4. Visit your site and **sign in with the Google account in `admin_email`.** It is the only admin.
5. Go to **Admin → Services → "Sync from SMMTurk"**. This pulls in all services and prices.
   Turn off any services or categories you don't want to sell, and set custom prices if you like.
6. Go to **Admin → Settings**, write your payment instructions for the "Add funds" page and add a support contact.
7. **Set up the cron job** (cPanel → Cron Jobs), to run every 5 minutes:
   ```
   */5 * * * * php /home/YOURUSER/public_html/cron.php
   ```
   or, if your host only allows URLs:
   ```
   https://yoursite.com/cron.php?key=YOUR_CRON_KEY
   ```
   This job updates order statuses, refunds canceled and partial orders automatically, and
   re-syncs prices every 6 hours.

## How money flows

- A customer pays you (PayPal, bank, crypto, and so on). In **Admin → Users & funds**, you enter the amount, and it's added to their balance.
- When they place an order, the charge (SMMTurk rate × your markup) is taken from their balance and the order is sent to SMMTurk.
  Your SMMTurk account pays SMMTurk's cost, so **keep your SMMTurk balance topped up.** The Admin dashboard shows it.
- If SMMTurk rejects an order (bad link, low provider balance, and so on), the customer gets their money back instantly.
- **Canceled** orders get a full refund. **Partial** orders get a refund for the undelivered part. Both happen automatically.

## Features

- Landing page, public price list, Google sign-in, CSRF protection
- Order form with search, category and service pickers, live price, min/max checks, and support for
  custom-comment services and packages
- "My orders" page with live status, start count, remains, and refunds
- Home page with a price calculator, how it works, order statuses and common questions
- Account page (totals, name) and a details page for every order
- Transaction history for every customer
- Admin: SMMTurk balance and sales stats, service sync, enable/disable, per-service pricing, the order list
  with manual refund and refill, crediting users with funds, and settings

## Files

```
config.php          ← your settings and API key
index.php           landing page
services.php        public price list
order.php           place an order
orders.php          customer order history
order-details.php   one order in detail
account.php         customer totals and name
platforms.php, platform.php, service.php   browse by network, one network, one service
saved.php           a customer's saved services
support.php, ticket.php   support tickets (answered in admin/tickets.php)
help.php, how-it-works.php   help pages (questions are in lib/faq.php)
terms.php, refunds.php, privacy.php   policies: read and adjust these before launch
funds.php           add-funds instructions + transaction history
admin/              admin panel (dashboard, services, orders, users, settings)
cron.php            status/price sync job
lib/                app code (SMMTurk client is lib/smm.php, waiting times are in lib/cooldown.php)
assets/             CSS + JS
data/               SQLite database (created automatically, blocked from the web)
tools/mock_provider.php   fake SMMTurk for local testing
```

## Testing locally without spending money

```
php -S 127.0.0.1:9000 tools/mock_provider.php
SMM_API_URL=http://127.0.0.1:9000/api/v2 SMM_API_KEY=test php -S 127.0.0.1:8000
```
Open http://127.0.0.1:8000.

## Sign in with Google

This is the only way to sign in, so the site needs it before anyone (including you) can use an account.

1. Open https://console.cloud.google.com/auth/clients, create a project and register the app (audience: **External**).
2. Create a client of type **Web application** and add the authorized redirect address
   `https://yoursite.com/google-callback.php`. The site's sign-in page shows the exact address until this is set up.
3. Put the client ID, the client secret and your own Google email (`admin_email`) in `config.php`.
   Google shows the secret only once, so copy it straight away.
4. On Google's **Audience** page, choose **Publish app**.

If it doesn't work:

- `redirect_uri_mismatch`: the address in Google isn't exactly the same as the site's. Check https, www and any sub-folder.
  Set `site_url` if the site sits behind a proxy. Changes at Google can take from 5 minutes to a few hours.
- `invalid_client`: the client ID or secret is wrong.
- "Could not reach Google": the host blocks outgoing HTTPS, or PHP has no certificate file. Ask the host.

Accounts made earlier with an email and password are kept. They open when their owner signs in with the Google account
that has the same email address.

## Crypto payments

Customers can pay with Bitcoin, Ethereum and Solana. CryptAPI makes an address for each deposit, watches it, and forwards
what arrives to the wallets in `config.php`. The customer's balance goes up automatically. You don't need an account or key.

CryptAPI only works for a domain you have verified, once:

1. Open https://cryptapi.io/verify_domain/, enter your domain and copy the value it shows.
2. Save it in **Admin → Settings → CryptAPI verification value**.
   `https://yoursite.com/.well-known/cryptapi-verification.txt` should now show it. On Nginx, add this to the server block:
   `location = /.well-known/cryptapi-verification.txt { gzip off; rewrite ^ /crypto-verify.php last; }`
3. Back on CryptAPI's page, choose **HTTPS file** and press **Verify**.

Then make one small real payment to test it; CryptAPI has no test mode. It takes 1% plus the network fee from what it forwards,
while the customer is credited with the full amount. The site must be on HTTPS with `site_url` set, and the cron job should
run, because it picks up payments whose notice was missed. Payments are listed in **Admin → Crypto**.
Payments under CryptAPI's minimum are lost, so the site doesn't accept deposits close to it.

## Deploy with Docker (VPS, Render, Railway and similar)

```
cp .env.example .env      # fill in the values
docker compose up -d --build
```
The site runs on port 8080; put an HTTPS proxy in front of it. Orders and prices update every 5 minutes without a cron job.
On a hosted platform, set the same values as environment variables and attach a persistent disk at `/data`.
Without that disk, customers and balances are lost on every deploy. Run only one instance, because the database is a file.

For busy times: in Render's Settings, set **Health Check Path** to `/health.php`. The server starts only as many PHP workers as fit in its memory (set `WEB_WORKERS` to choose the number), so a rush of visitors waits a moment instead of crashing it. More visitors need a plan with more memory and CPU, not more instances.

## Before you go live

- Use **HTTPS** (most hosts offer free SSL) and set `site_url`.
- Set `admin_email` to your Google email. Only that account can open the admin pages.
- Read `privacy.php`, `terms.php` and `refunds.php` and check that they match how you run the site.
- Back up the `data/` folder (or the `/data` disk) regularly.
- On Nginx, the `.htaccess` rules don't apply. Add this to the server block:
  ```
  location ~ ^/(lib|data|tools|docker)/ { deny all; }
  location ~ (/\.|/config\.php$|/Dockerfile$|\.(sqlite|sqlite-wal|sqlite-shm|md|yml|sh)$) { deny all; }
  ```
- Selling engagement breaks the terms of service of most social platforms. Accounts that use it can be restricted.
  Put a clear terms page on your site, and check that this kind of service is allowed under your host's and your payment processor's rules.
