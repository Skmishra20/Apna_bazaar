# Apna Bazaar — Hyperlocal Grocery MVP

A locally runnable PHP 8 + MySQL 8 hyperlocal grocery platform for XAMPP.

## Stack
- PHP 8+
- MySQL 8+
- PDO + prepared statements
- HTML/CSS/Vanilla JS
- Session authentication + role authorization
- No React/Node/Laravel/Docker required

## Run locally

1. Install XAMPP.
2. Start **Apache** and **MySQL**.
3. Copy this folder to:
   `C:\xampp\htdocs\apna-bazaar\`
4. Open phpMyAdmin.
5. Import `database/schema.sql`.
6. Import `database/seed.sql`.
7. Open:
   `http://localhost/apna-bazaar/`

Default database connection:
- host: 127.0.0.1
- database: apna_bazaar
- user: root
- password: empty

If your MySQL password is different, set environment variables `AB_DB_HOST`, `AB_DB_NAME`, `AB_DB_USER`, `AB_DB_PASS` or edit `config/database.php`.

## Demo accounts

All demo accounts use:

`Password@123`

- Admin: admin@apnabazaar.local
- Shopkeeper: ravi@apnabazaar.local
- Shopkeeper: suresh@apnabazaar.local
- Delivery: amit@apnabazaar.local
- Delivery: neha@apnabazaar.local
- Customer: rahul@apnabazaar.local
- Customer: priya@apnabazaar.local
- Customer: arjun@apnabazaar.local

## Core flow

Customer registers/logs in -> browses products -> adds to cart -> adds/selects address -> checkout with COD -> order is created transactionally -> shopkeeper accepts/prepares/marks ready -> admin assigns delivery partner -> delivery partner picks up/out-for-delivery/delivers -> customer sees delivered order.

## Important MVP choices

- COD is live.
- UPI is shown as pending/unavailable; no fake payment gateway is implemented.
- Admin manually assigns delivery.
- Delivery charge is currently ₹10 in checkout as the initial MVP default. Move this into an admin settings table before production.
- Multiple shops are supported.
- Historical order prices are stored in `order_items.purchase_price`.
- Stock is checked under transaction/row locking during checkout.

## Security

The MVP includes:
- `password_hash()` / `password_verify()`
- PDO prepared statements
- session authentication
- role checks
- CSRF tokens for state-changing forms
- server-side validation
- output escaping
- protected role-specific pages
- transactional checkout

Before public deployment, add HTTPS, secure cookie flags, rate limiting, audit logging, centralized error logging, backup/restore, and production secrets management.

## Basic test checklist

### Customer
- Register/login
- Search products
- Add to cart
- Checkout with a saved address
- Verify stock decreases
- Verify order appears

### Shopkeeper
- Login
- View order
- Accept
- Prepare
- Mark ready
- Add products

### Admin
- Login
- View order
- Assign delivery partner to READY_FOR_PICKUP order

### Delivery
- Login
- View assigned order
- Picked Up
- Out for Delivery
- Delivered

### Security
- Try another role's URL while logged out
- Try another role's dashboard while logged in
- Submit an invalid CSRF token
- Try ordering more than available stock
