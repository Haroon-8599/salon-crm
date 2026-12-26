# Database Architecture & Relationships

## Overview

The database uses **MySQL 8 / MariaDB (InnoDB)** with `utf8mb4` encoding, `DECIMAL(10,2)` / `DECIMAL(12,2)` for all monetary columns, `DECIMAL(12,3)` for inventory quantities, and strict foreign keys.

Every tenant-scoped table carries `salon_id INT UNSIGNED NOT NULL` referencing `salons(id) ON DELETE CASCADE` so multiple independent salons remain isolated at the data layer.

## Core Entity Groups

### 1. Multi-Tenant & White-Label Configuration
- `salons` (1) ─── (1) `salon_settings`: stores dynamic brand name, logo/favicon paths, primary/secondary/accent colours, currency, tax rules, opening/closing hours, booking policies, loyalty earn/redeem ratios, and segmentation thresholds.

### 2. RBAC, Users & Security
- `roles` (1) ─── (*) `users` (*) ─── (1) `salons`
- `roles` (*) ─── (*) `permissions` via `role_permissions`
- `users` (1) ─── (*) `password_reset_tokens`
- `login_attempts`: IP + identifier tracking for login rate limiting
- `audit_logs`: immutable audit trail of sensitive business actions

### 3. Staff, Shifts, Attendance & Leaves
- `staff` (0..1) ─── (1) `users`
- `staff` (1) ─── (*) `staff_shifts` (unique per `staff_id, day_of_week` with break windows)
- `staff` (1) ─── (*) `staff_attendance` (unique per `staff_id, attendance_date`)
- `staff` (1) ─── (*) `staff_leaves` (approved leaves block online booking slots)

### 4. Services, Packages & Consumables
- `service_categories` (1) ─── (*) `services`
- `staff` (*) ─── (*) `services` via `staff_services`
- `services` (1) ─── (*) `staff_service_pricing` (designation/tier overrides)
- `service_packages` (*) ─── (*) `services` via `service_package_items`
- `services` (*) ─── (*) `products` via `service_products` (estimated consumable usage)

### 5. Customer CRM, Consents & Clinical Notes
- `customers` (`UNIQUE (salon_id, phone_normalized)` prevents duplicate customer profiles within a salon)
- `customers` (1) ─── (*) `customer_consents` (gates treatment notes, before/after photos, and marketing channels)
- `customers` (1) ─── (*) `customer_notes`
- `customers` (1) ─── (*) `customer_photos` (served only through authorized `/secure-file/customer-photo/{id}`)

### 6. Appointments & Walk-In Queue
- `appointments` (`UNIQUE (salon_id, booking_ref)`, `UNIQUE (salon_id, idempotency_key)`)
- `appointments` (1) ─── (*) `appointment_services` (snapshots historical price, tax rate, and duration)
- `appointments` (1) ─── (*) `appointment_status_history`
- `walkin_queue` (`UNIQUE (salon_id, queue_date, token_number)`)

### 7. POS Billing, Payments, Refunds & Expenses
- `invoices` (`UNIQUE (salon_id, invoice_number)`, `UNIQUE (salon_id, idempotency_key)`)
- `invoices` (1) ─── (*) `invoice_items`
- `invoices` (1) ─── (*) `payments` (supports split and partial payments)
- `invoices` (1) ─── (*) `refunds`
- `cash_reconciliations` (`UNIQUE (salon_id, reconciliation_date)`)
- `expenses`

### 8. Inventory & Stock Movements
- `product_categories` (1) ─── (*) `products` (*) ─── (0..1) `suppliers`
- `purchases` (1) ─── (*) `purchase_items`
- `products` (1) ─── (*) `inventory_batches` (FIFO & expiry tracking)
- `products` (1) ─── (*) `inventory_movements` (immutable ledger; stock cannot change without an audit movement row)
- `service_consumption` links stylist-recorded usage (`appointment_service_id`) so POS billing avoids double-deducting consumables

### 9. Memberships, Loyalty & Commissions
- `membership_plans` (1) ─── (*) `customer_memberships` (1) ─── (*) `membership_usage`
- `customers` (1) ─── (*) `loyalty_transactions` (`UNIQUE` reference key prevents duplicate earn/redeem)
- `commission_rules` ─── `commission_transactions` (*) ─── (0..1) `commission_settlements`

### 10. Marketing, Notifications & Feedback
- `message_templates` ─── `marketing_campaigns` (1) ─── (*) `campaign_recipients`
- `notifications` (in-app alert bell)
- `notification_logs` (`UNIQUE (salon_id, dedup_key)` prevents duplicate sends)
- `customer_feedback`
