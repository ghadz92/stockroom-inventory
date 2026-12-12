# Stockroom - Inventory System

A small stockroom app for an office or school. Staff ask for supplies, the Admin orders them, and every item that comes in or goes out is recorded.

Built with CodeIgniter 4 and SQLite. Everything lives in one data file, so there is no database server to set up.

This is a portfolio project, shared so you can read the code. All rights reserved: please ask before reusing it.

## What it does

1. **Request.** Staff write a purchase request.
2. **Order.** The Admin turns a request into a purchase order for a supplier.
3. **Delivery.** The Admin records the delivery receipt and what was accepted.
4. **Review.** The Admin checks for damaged goods. Good items are added to stock. Damaged ones stay owed by the supplier.
5. **Withdraw.** Items are released to someone, and the stock goes down. A release is refused if there is not enough on the shelf.

There are two roles. **Admin** can do everything. **Staff** can make requests and withdrawals. A new sign-up stays switched off until an Admin approves it.

Slips and reports can be printed, and the lists export to Excel.

## Highlights

- Stock only changes inside database transactions, with one conditional `UPDATE`, so two people can never release the same items twice.
- Every stock change leaves a trace (restock history per item).
- Login and sign-up are rate limited, logout needs a POST with a CSRF token, and pages are sent with security headers and a Content Security Policy.
- Plain PHP and plain JavaScript. No front-end framework, no build step.

## Run it

You need PHP 8.2 or newer with the `intl`, `mbstring`, `sqlite3` and `zip` extensions.

```
cp .env.example .env
php spark serve --port 8082
```

Open <http://localhost:8082> and log in as `admin` with password `admin123`. Change the password after signing in. The tables and the `admin` account are created on the first request, and the data file is `writable/inventory.db`.

To back up, stop the app and copy that file.

## Notes

- The app speaks plain HTTP. Use it on `localhost` or a trusted network. Put it behind HTTPS before anyone outside can reach it.
- `vendor/` is included so the project runs straight after cloning. There is no `composer.json`.

## Where things are

- `app/` has the controllers, models, views and config.
- `public/` is the web root (CSS, JS, images).
- `writable/` holds the database and runtime files, which are not committed.
