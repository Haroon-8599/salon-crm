# Hostinger Shared Hosting Deployment Guide

This guide walks through deploying **Salon CRM** on Hostinger shared hosting (or any cPanel/hPanel PHP + MySQL hosting) without requiring Node.js, Python, Docker, Redis, or root access.

---

## Requirements

- **PHP**: 8.2 or 8.3 (with extensions: `pdo_mysql`, `mbstring`, `fileinfo`, `json`, `openssl`, `gd`)
- **Database**: MySQL 8.0+ or MariaDB 10.4+ (InnoDB enabled)
- **Web Server**: Apache with `mod_rewrite` enabled (`.htaccess` supported)

---

## Step-by-Step Deployment

### 1. Select Supported PHP Version
1. Log in to **Hostinger hPanel -> Advanced -> PHP Configuration**.
2. Select **PHP 8.2** (or **8.3**).
3. Ensure `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, and `openssl` are enabled in **PHP Extensions**.

### 2. Create MySQL Database
1. Go to **hPanel -> Databases -> Management**.
2. Create a new database (e.g., `u123456_saloncrm`).

### 3. Create Database User
1. In the same screen, create a MySQL user with a strong password and assign **All Privileges** to the new database.
2. Note the database host (usually `localhost` or `127.0.0.1`), database name, username, and password.

### 4. Import `database/schema.sql` through phpMyAdmin
1. Open **hPanel -> Databases -> phpMyAdmin** for your database.
2. Click **Import**, choose `database/schema.sql`, and click **Go**.
3. Verify all tables are created with InnoDB and `utf8mb4_unicode_ci`.
4. *(For existing pre-redesign installations only)*: Import `database/migrations/2026_12_26_ui_billing_images.sql` and `database/migrations/2026_12_26_service_images_fix.sql` non-destructively in phpMyAdmin instead of re-importing `schema.sql`.

### 5. Optional: Import Demonstration Data
- **For a demo/sandbox showcase only**: Import `database/seed.sql` via phpMyAdmin (creates `"The Style Studio"` demo salon with 60 customers, 30 services, 100 appointments, 80 invoices). See `database/DEMO_CREDENTIALS.md`.
- **For a live production salon**: Skip `seed.sql` and use Step 14 (`install.php`) to create your fresh owner account!

### 6. Configure Environment Credentials (`.env`)
1. Copy `.env.example` to `.env` in the project root.
2. Update:
   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.com
   APP_TIMEZONE=Asia/Kolkata
   APP_KEY=<generate-random-32-char-string>

   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=u123456_saloncrm
   DB_USER=u123456_salonuser
   DB_PASS=<your-db-password>

   SESSION_SECURE_COOKIE=true
   FORCE_HTTPS=true
   CRON_SECRET=<generate-random-secret>
   ```
   *(If deploying into a subdirectory like `https://yourdomain.com/salon`, set `APP_URL=https://yourdomain.com/salon`.)*

### 7. Upload Application Files
Upload all folders (`app/`, `config/`, `cron/`, `database/`, `public/`, `routes/`, `storage/`, `.env`, `.htaccess`) via **File Manager** or **FTP/SFTP**.

### 8. Configure the `public_html` Directory
Choose **Option A (Recommended)** or **Option B (When Document Root Cannot Be Changed)**:
- **Option A (Best Security)**: Place the project outside `public_html` (e.g., `/home/u123456/salon-app/`) and point your domain's document root to `/home/u123456/salon-app/public`, or copy contents of `public/` into `public_html/` and update `BASE_PATH` in `public_html/index.php`.
- **Option B (Shared Root / Subdirectory)**: Upload the entire project directly into `public_html/` (or `public_html/salon/`). The included root `.htaccess` automatically blocks direct web access to `app/`, `config/`, `database/`, `storage/`, `cron/`, and `.env`, while forwarding requests to `public/`.

### 9. Verify `.htaccess` URL Rewriting
Visit `https://yourdomain.com/login` and `https://yourdomain.com/services`. Both should load cleanly without `index.php` in the URL. Also verify `https://yourdomain.com/.env` returns `403 Forbidden`.

### 10. Configure Custom Domain
Point your domain DNS `A` record to your Hostinger IP in **hPanel -> Domains**.

### 11. Enable HTTPS (SSL)
In **hPanel -> Security -> SSL**, install a free Let's Encrypt SSL certificate and enable **Force HTTPS**. Set `FORCE_HTTPS=true` and `SESSION_SECURE_COOKIE=true` in `.env`.

### 12. Set Secure File Permissions
- Directories: `755` (`storage/`, `storage/uploads/`, `storage/logs/`, `storage/backups/`)
- Files: `644` (`.env` can be `600` or `640`)

### 13. Configure Cron Jobs in hPanel
Go to **hPanel -> Advanced -> Cron Jobs** and add:
- **Appointment Reminders** (Hourly):
  `php /home/u123456/domains/yourdomain.com/public_html/cron/appointment-reminders.php`
- **Membership Expiry Reminders** (Daily at 09:00):
  `php /home/u123456/domains/yourdomain.com/public_html/cron/membership-reminders.php`
- **Scheduled Marketing Campaigns** (Every 15 mins):
  `php /home/u123456/domains/yourdomain.com/public_html/cron/marketing-campaigns.php`

### 14. Create the Initial Owner Account
1. Visit `https://yourdomain.com/install.php` (if you did not import `seed.sql`).
2. Enter your Salon Name, Owner Name, Email, Phone, and a strong password.
3. Submitting creates `storage/installed.lock` so `install.php` cannot be re-run.

### 15. Disable Development Error Messages
Confirm `APP_ENV=production` and `APP_DEBUG=false` in `.env`. All runtime errors are written privately to `storage/logs/app.log`.

### 16. Configure Automated Backups
Enable daily/weekly automated database backups in **hPanel -> Files -> Backups** or export via phpMyAdmin regularly into `storage/backups/` (kept protected from web access).

### 17. Post-Deployment Verification Checklist
- [ ] Sign in as Owner, configure Salon Name, Logo, Colours, Tax & Opening Hours in **Admin -> Branding & Settings**.
- [ ] Verify public portal `/` displays your custom salon branding.
- [ ] Test an end-to-end online booking -> receptionist check-in -> POS checkout -> digital invoice print.
- [ ] Confirm `.env` and `database/schema.sql` return `403 Forbidden` if requested via browser.
