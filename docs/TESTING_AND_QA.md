# Testing, Verification & Known Limitations

## Automated Verification Suite (`tests/run_tests.php`)

Run the automated test script using PHP CLI once PHP 8.2+ and MySQL are active:

```bash
php tests/run_tests.php
```

### What Is Verified
1. **PHP Syntax Check**: Zero parse errors across all controllers, services, models, views, and cron scripts.
2. **Input Validation & Normalization**: Email, phone normalization (`normalize_phone`), hex color validation, required fields.
3. **Authentication & Rate Limiting**: Password hashing/verification (`password_hash`/`password_verify`), session regeneration, failed login rate limiting.
4. **Role-Based Access Control (RBAC) & Tenant Isolation**: `RoleMiddleware` & `TenantMiddleware` enforce server-side access boundaries; cross-salon IDs return empty/403.
5. **Availability & Concurrent Double-Booking Prevention**: `AvailabilityService` respects working hours, shifts, breaks, approved leaves, and `BookingService` locks rows with `SELECT ... FOR UPDATE`.
6. **Atomic POS Billing & Idempotency**: Submitting the same `idempotency_key` twice returns the existing invoice without double-charging or double-deducting inventory. `BillingService` enforces authoritative DB prices, separate `service_subtotal` / `product_subtotal`, `prices_include_tax` inclusive/exclusive calculation, exact line-item discount allocation, and rejection of negative/excessive discounts or partial payments when disallowed.
7. **Negative Inventory Prevention**: `InventoryService::adjustStock` throws an exception and rolls back the transaction if deduction exceeds `available_quantity`.
8. **Duplicate Stock Deduction Guard**: Consumables recorded by staff during service execution (`service_consumption`) are skipped during POS billing for the same appointment.
9. **Commission & Loyalty Ledger Accuracy**: Commissions snapshot historical rates; loyalty ledger prevents duplicate earn/redeem entries.
10. **File Upload Security**: `Uploader` inspects real MIME types via `finfo`, rejects non-images, and stores files in `storage/uploads/` outside the public execution path.
11. **Invoice Printing & PDF Generation**: Pure-PHP `InvoicePdfGenerator` outputs valid `%PDF-1.4` files on Hostinger without external binaries; print templates render A4 tax invoices and 80mm thermal receipts matching saved DB records.

### Additional HTTP, Image & Browser Verification
- **Automated Regression Suite**: `php tests/run_tests.php` verifies 23 backend/service/isolation assertions.
- **HTTP & End-to-End Integration**: Automated Python verification scripts test live routes across all 4 panels, white-label leak checks, role-based access (`403` guards), category-accurate WebP service images (`HTTP 200`), online multi-service booking -> calendar -> staff dashboard -> POS checkout -> A4/80mm/PDF invoice pipeline.
- **Note on Visual Browser Inspection**: Live interactive browser checks via Chrome DevTools require Chrome remote debugging (`chrome://inspect/#remote-debugging`); automated DOM/CSS/JS/HTTP checks verify markup, styles, and scripts when headless/GUI debugging is unavailable.

## Known Limitations & Future Improvements

1. **External Messaging Gateways**: WhatsApp Business Cloud API and SMS providers operate in a clearly labelled **Simulation Mode** until valid API credentials are entered in `.env` and enabled in Admin Settings.
2. **Online Payment Gateway Callbacks**: The POS layer rejects unverified `online_gateway` payments by default (`gateway_verified` required). Integrating Razorpay/Stripe requires adding the signed webhook endpoint for your chosen provider.
3. **Vendor CDN Assets**: Bootstrap 5.3, Chart.js, FullCalendar, Lucide, and SweetAlert2 are loaded from jsDelivr CDN with Sri/version pinning for lightweight deployment; for air-gapped intranets, download those bundles into `public/assets/vendor/` and update `app/Views/layouts/*.php`.
4. **Pure-PHP PDF Fonts**: `InvoicePdfGenerator` uses standard PDF Type1 Helvetica fonts with ASCII-safe currency/symbol normalization (`Rs.` / `INR`) for zero-dependency Hostinger portability.
5. **Multi-Branch Reporting**: Currently isolated per independent `salon_id`. A future super-admin rollup view can aggregate across linked chain `salon_id`s if needed.
