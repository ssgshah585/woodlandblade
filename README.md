# WOODLAND BLADE — Handcrafted Damascus Steel E-Commerce Platform

A complete, production-ready luxury e-commerce storefront, advance-payment checkout system, financial Profit & Loss accounting engine, trackable social campaign link analytics system, and RBAC-protected executive admin dashboard built with **PHP 8.2+ (MVC + PDO)**, **MySQL / MariaDB**, **Compiled Tailwind CSS**, and **Vanilla JavaScript**.

Designed specifically to run smoothly on local **XAMPP (Windows)** and deploy cleanly to standard **cPanel shared hosting** (`https://woodlandblade.com`) with **zero Node.js, Python, Redis, Docker, or Composer runtime dependencies**.

---

## Key Capabilities

- **Luxury Storefront**: Obsidian `#0C0E0D`, Graphite `#171A18`, Forest Green `#183A2C`, Antique Gold `#C4A46A`, Champagne Cream `#F2EDE4`, Steel Silver `#AAB2B4`. Includes full-screen hero, admin-controlled animated announcement ticker, 10 database-driven categories, 32 demonstration Damascus steel products, interactive filters, quick-view modal, mini-cart drawer, gallery zoom + lightbox, wishlist, and full SEO (`sitemap.xml`, `robots.txt`, Open Graph, JSON-LD `Product` schema).
- **Advance Bank Transfer Checkout (No COD)**: Configurable **Full Advance Payment (100%)** or **Partial Advance Deposit** modes. Supports multiple admin bank accounts, IBAN/SWIFT instructions, protected payment proof uploads (`storage/protected_uploads/`), and strict independent admin verification before fulfillment or revenue recognition.
- **Executive Profit & Loss Accounting Engine**: Automated P&L statements (`Daily`, `Weekly`, `Monthly`, `Yearly`, `Custom Range`), historical `order_items` cost snapshots, restocked-refund COGS reversal, operating expense tracking (explicitly preventing double-counting of inventory acquisition vs COGS), outbound carrier cost reconciliation, product/category/order/campaign profitability breakdowns, and pure-PHP **PDF & CSV exports**.
- **Special Sales Tracking Links (`/r/{slug}`)**: Dynamic link builder for Instagram, Facebook, TikTok, WhatsApp, Pinterest, YouTube, and Email with scannable offline SVG QR codes, bot/admin-preview filtering, 30-day last-eligible-click attribution, optional auto-applied coupons, and strict reporting separating **Orders Placed** vs **Orders Awaiting Payment** vs **Payment-Verified Orders & Confirmed Sales**.
- **Manageable Animated Sale Banner**: Admin controls message lines, separator glyph, text/background colors, font size/weight, scroll speed (`px/sec`), scroll direction, pause-on-hover, position, scheduling, and live preview.
- **Role-Based Admin Panel (`/admin`)**: Secure first-time setup wizard (`/admin/setup`), brute-force rate limiting, audit logging, product/category/inventory/order/shipment/review/CMS/SMTP/currency/shipping/security management.

---

## Local Development Setup (XAMPP on Windows)

1. **Place Project in XAMPP**:
   Ensure the project sits inside `C:\xampp\htdocs\woodland blade` (or your configured virtual host pointing to `public/`).
2. **Start Apache & MySQL** from the XAMPP Control Panel.
3. **Create Database & Import Schema + Demo Data**:
   Open `http://localhost/phpmyadmin` (or run via CLI):
   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS woodland_blade CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   cmd /c "C:\xampp\mysql\bin\mysql.exe -u root woodland_blade < `"C:\xampp\htdocs\woodland blade\database\schema.sql`""
   cmd /c "C:\xampp\mysql\bin\mysql.exe -u root woodland_blade < `"C:\xampp\htdocs\woodland blade\database\seeds\seed_demo_data.sql`""
   ```
4. **Configure Environment**:
   Copy `.env.example` to `.env` and confirm local DB settings (`DB_HOST=127.0.0.1`, `DB_DATABASE=woodland_blade`, `DB_USERNAME=root`, `DB_PASSWORD=`).
5. **Open Storefront & Create First Admin Account**:
   - Storefront: `http://localhost/woodland%20blade/` (or `http://localhost/woodland%20blade/public/`)
   - First-Time Admin Setup: `http://localhost/woodland%20blade/admin/setup`
   - Admin Console: `http://localhost/woodland%20blade/admin`
6. **Recompiling CSS (Optional during UI customization)**:
   ```powershell
   .\tools\tailwindcss.exe -i .\resources\css\input.css -o .\public\assets\css\app.min.css --minify
   ```

---

## Automated Verification Suite

Run the comprehensive PHP test suite covering routing, database integrity, cart & coupon validation, inventory concurrency reservations, advance payment non-auto-verification, Profit & Loss accounting formulas, tracking link attribution & paid-vs-unpaid separation, PDF/QR generators, RBAC permissions, and security protections:

```powershell
C:\xampp\php\php.exe tests\run_tests.php
```

---

## Production Deployment (`https://woodlandblade.com`)

See [`deployment/DEPLOYMENT_CHECKLIST.md`](deployment/DEPLOYMENT_CHECKLIST.md) and [`deployment/SECURITY_CHECKLIST.md`](deployment/SECURITY_CHECKLIST.md) for complete step-by-step cPanel deployment, phpMyAdmin migration, HTTPS enforcement, SMTP setup, and pre-launch demo-data purge instructions.

