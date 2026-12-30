# Woodland Blade — cPanel Production Deployment & Launch Checklist

## Part A: Export Local XAMPP Database
1. Open `http://localhost/phpmyadmin` in your browser.
2. Select the `woodland_blade` database.
3. Click **Export** -> **Quick** -> Format **SQL** -> **Go** (or export cleanly via `C:\xampp\mysql\bin\mysqldump.exe -u root woodland_blade > woodland_blade_backup.sql`).
4. Note: If you want to launch cleanly without demonstration products/orders/reviews, either run `database/seeds/remove_demo_data.sql` before exporting OR use **Admin -> Configuration -> General & SMTP -> Remove All Demo Data** after deploying.

## Part B: Create cPanel MySQL Database & User
1. Log in to **cPanel** -> **MySQL Database Wizard**.
2. Create a database (e.g., `cpuser_woodland`).
3. Create a database user with a strong generated password and assign **ALL PRIVILEGES** to the database.
4. Open **phpMyAdmin** inside cPanel, click your new database, click **Import**, and upload your `.sql` export (or upload `database/schema.sql` followed by `database/seeds/seed_demo_data.sql`).

## Part C: Upload Application Files Safely (Private Files Outside `public_html`)
1. Via cPanel **File Manager** or **SFTP**, create `/home/YOUR_USER/woodlandblade/`.
2. Upload these folders into `/home/YOUR_USER/woodlandblade/`:
   - `app/`
   - `config/`
   - `database/`
   - `routes/`
   - `storage/`
3. Upload everything INSIDE local `public/` (`assets/`, `uploads/`, `.htaccess`, etc.) directly into `/home/YOUR_USER/public_html/`.
4. Copy `deployment/cpanel_public_html_index.php` as `/home/YOUR_USER/public_html/index.php` and verify `APP_ROOT` matches `/home/YOUR_USER/woodlandblade`.
5. Copy `deployment/cpanel_htaccess_root.txt` as `/home/YOUR_USER/public_html/.htaccess` (enforces HTTPS + HSTS + caching).

## Part D: Configure `.env` & Permissions
1. Copy `.env.example` to `/home/YOUR_USER/woodlandblade/.env`.
2. Update production values:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://woodlandblade.com`
   - `APP_KEY=` (generate a unique 64-character random hex string)
   - `SESSION_SECURE=true`
   - `FORCE_HTTPS=true`
   - `DB_HOST=localhost` (or cPanel MySQL host)
   - `DB_DATABASE=cpuser_woodland`
   - `DB_USERNAME=cpuser_wbuser`
   - `DB_PASSWORD=...`
   - `SMTP_ENABLED=true`, `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, `SMTP_PASSWORD`
3. Set folder permissions:
   - `storage/logs`, `storage/cache`, `storage/protected_uploads` -> `0750` (writable by PHP)
   - `public_html/uploads` -> `0755` (writable by PHP)
   - `.env` -> `0600`

## Part E: Production Launch Verification Checklist
- [ ] Visit `https://woodlandblade.com` — verify HTTPS lock icon, homepage imagery, and animated banner ticker.
- [ ] Visit `https://woodlandblade.com/admin/setup` — create your real Super Administrator account (min 10-char password).
- [ ] Log in to `/admin`, go to **Configuration -> Bank Accounts**, remove demo placeholder accounts, and enter your real business bank details.
- [ ] Go to **Configuration -> General & SMTP**, configure SMTP, upload your official logo/favicon, and purge demo records (`REMOVE_DEMO_DATA`).
- [ ] Add your real products and verify image uploads work in `public_html/uploads/`.
- [ ] Place a real test checkout order, verify **No Cash on Delivery** is shown, submit a test payment proof, confirm it cannot be accessed publicly by direct URL, and verify admin approval updates P&L & inventory.
- [ ] Create a test tracking link `/r/launch-test`, visit it in a private browser window, place & verify a test order, and confirm campaign conversion tracking updates cleanly.
- [ ] Verify `/sitemap.xml` and `/robots.txt` return valid responses.

