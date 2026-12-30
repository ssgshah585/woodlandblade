# Woodland Blade — Cybersecurity Verification Checklist

1. **Database & Credentials Isolation**:
   - All database credentials, SMTP credentials, and `APP_KEY` live in `.env` outside `public_html` (and blocked by `.htaccess`).
   - All SQL queries use PDO prepared statements (`ATTR_EMULATE_PREPARES => false`).

2. **Authentication, Password & Session Hardening**:
   - Passwords hashed with PHP `password_hash(..., PASSWORD_DEFAULT)`.
   - Zero hardcoded default production admin passwords; first admin is initialized securely via `/admin/setup` which locks permanently after creation.
   - `Session::regenerate()` called on every login & logout.
   - Cookies configured with `HttpOnly`, `SameSite=Lax`, and `Secure` when HTTPS is active.
   - Brute-force login rate limiting recorded in `login_attempts` (5 failed admin attempts / 6 customer attempts per 15-minute window).

3. **CSRF, XSS & Upload Protection**:
   - Every state-changing POST route protected by `CsrfMiddleware` (`hash_equals`).
   - All template outputs escaped via `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
   - Admin CMS HTML sanitized against `<script>`, `<iframe>`, `on*` handlers, and `javascript:` links.
   - Public image uploads validated via `finfo` MIME check + `getimagesize()`.
   - Customer bank payment proofs & expense receipts stored in `storage/protected_uploads/` (blocked by `.htaccess` `Require all denied` + `php_flag engine off`) and streamed only through authenticated Admin authorization checks.

4. **Advance Payment & Financial Integrity**:
   - Cash on Delivery (COD) is completely absent and rejected server-side.
   - Submitting a bank transfer reference/proof moves order status only to `verification_pending` — never auto-verified.
   - Unverified orders are excluded from verified revenue, P&L profit, and confirmed campaign sales.
   - Inventory reservations and commits execute inside `Database::transaction()` using `SELECT ... FOR UPDATE` row locks.
   - Guest order tracking requires both exact Order Number AND cryptographic 48-char `tracking_token` (or exact Order Number + matching billing email).

