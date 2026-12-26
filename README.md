# Salon CRM & Management System

A production-oriented, white-label, multi-tenant **Salon CRM & Management System** built with **PHP 8.2+ (OOP MVC)**, **MySQL 8 / MariaDB (PDO)**, **Bootstrap 5.3**, **Chart.js**, and **FullCalendar**. Designed for Hostinger shared web hosting with zero background daemon dependencies.

## Key Highlights

- **100% White-Label & Multi-Tenant**: Configure Salon Name, Logo, Favicon, Primary/Secondary/Accent Colours, GST/Tax settings, Opening Hours, and Website Banners dynamically via `salon_settings` without touching source code.
- **4 Role-Isolated Application Panels**:
  1. **Admin / Salon Owner**: 16-KPI Business Dashboard, 7 interactive Chart.js analytics views, Customer CRM (consent-gated clinical notes & photos, segmentation), Service Catalogue & Packages, Staff & Attendance/Shifts/Leaves, Inventory & FIFO Batches, Silver/Gold/Platinum Memberships & Loyalty Ledger, Financial & Operational Reports (CSV + Print), Marketing Campaigns & WhatsApp Click-to-Chat, Expenses, Commissions & Settlements, Branding Settings.
  2. **Receptionist**: FullCalendar Scheduling (with DB-locked conflict prevention), Live Walk-In Queue (AJAX polling + privacy-safe lobby screen `/queue-display`), Quick Customer Desk, and Full POS Billing (split/partial payments, GST CGST/SGST, membership & loyalty discounts, refunds, WhatsApp receipt share, daily cash reconciliation).
  3. **Staff / Stylist**: Personal Dashboard, Availability Toggle, Assigned Services Execution (start service, record consumed products without double-deducting at POS, complete service, report delays), and Personal Commission Dashboard.
  4. **Customer Portal & Public Website**: Branded Salon Landing Page, Filterable Service Catalogue, 8-Step Online Appointment Booking with real-time dynamic time-slot calculation, and Secure Customer Account (upcoming/past bookings, Book Again, policy-enforced cancel/reschedule, printable invoices, feedback).

## Quick Local Setup

1. Create a MySQL database (e.g. `salon_crm`).
2. Import `database/schema.sql`.
3. Optionally import `database/seed.sql` for the `"The Style Studio"` demonstration dataset (see `database/DEMO_CREDENTIALS.md`).
4. Copy `.env.example` to `.env` and set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `APP_URL`.
5. Serve `public/` via PHP built-in server or Apache:
   ```bash
   php -S localhost:8000 -t public
   ```
6. Open `http://localhost:8000` (or `http://localhost:8000/install.php` if starting with an empty database).

## Documentation

- [Hostinger Deployment Guide](DEPLOYMENT.md)
- [Database Relationships](docs/DATABASE_RELATIONSHIPS.md)
- [Feature Completion Checklist](docs/FEATURE_CHECKLIST.md)
- [Testing & QA Documentation](docs/TESTING_AND_QA.md)
- [Demonstration Credentials](database/DEMO_CREDENTIALS.md)
