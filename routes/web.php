<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\Admin\CommissionController as AdminCommissionController;
use App\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Controllers\Admin\ExpenseController;
use App\Controllers\Admin\InventoryController;
use App\Controllers\Admin\MarketingController;
use App\Controllers\Admin\MembershipController;
use App\Controllers\Admin\ReportController;
use App\Controllers\Admin\ServiceController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\StaffController;
use App\Controllers\Customer\AccountController;
use App\Controllers\Customer\BookingController;
use App\Controllers\Customer\PublicPortalController;
use App\Controllers\Receptionist\CalendarController;
use App\Controllers\Receptionist\CustomerQuickController;
use App\Controllers\Receptionist\PosController;
use App\Controllers\Receptionist\QueueController;
use App\Controllers\Staff\AppointmentController as StaffAppointmentController;
use App\Controllers\Staff\CommissionController as StaffCommissionController;
use App\Controllers\Staff\DashboardController as StaffDashboardController;

/** @var \App\Core\Router $router */

// Public Salon Website & Online Booking (Panel 4 Public)
$router->get('/', [PublicPortalController::class, 'home'], ['tenant']);
$router->get('/services', [PublicPortalController::class, 'services'], ['tenant']);
$router->get('/book', [BookingController::class, 'show'], ['tenant']);
$router->post('/book/confirm', [BookingController::class, 'confirm'], ['tenant', 'csrf']);
$router->get('/queue-display', [QueueController::class, 'publicDisplay'], ['tenant']);

// Authentication
$router->get('/login', [AuthController::class, 'showLogin'], ['tenant']);
$router->post('/login', [AuthController::class, 'login'], ['tenant', 'csrf']);
$router->get('/register', [AuthController::class, 'showRegister'], ['tenant']);
$router->post('/register', [AuthController::class, 'register'], ['tenant', 'csrf']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth', 'csrf']);
$router->get('/forgot-password', [AuthController::class, 'showForgotPassword'], ['tenant']);
$router->post('/forgot-password', [AuthController::class, 'sendResetLink'], ['tenant', 'csrf']);
$router->get('/reset-password', [AuthController::class, 'showResetPassword'], ['tenant']);
$router->post('/reset-password', [AuthController::class, 'resetPassword'], ['tenant', 'csrf']);

// Panel 1: Admin / Salon Owner
$router->get('/admin/dashboard', [AdminDashboardController::class, 'index'], ['auth', 'tenant', 'role:admin']);

$router->get('/admin/customers', [AdminCustomerController::class, 'index'], ['auth', 'tenant', 'role:admin']);
$router->get('/admin/customers/export', [AdminCustomerController::class, 'exportCsv'], ['auth', 'tenant', 'role:admin']);
$router->post('/admin/customers', [AdminCustomerController::class, 'store'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/customers/recalculate-segments', [AdminCustomerController::class, 'recalculateSegments'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->get('/admin/customers/{id}', [AdminCustomerController::class, 'show'], ['auth', 'tenant', 'role:admin']);
$router->post('/admin/customers/{id}/update', [AdminCustomerController::class, 'update'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/customers/{id}/toggle-archive', [AdminCustomerController::class, 'toggleArchive'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/customers/{id}/consents', [AdminCustomerController::class, 'saveConsent'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/customers/{id}/notes', [AdminCustomerController::class, 'addNote'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/customers/{id}/photos', [AdminCustomerController::class, 'uploadPhoto'], ['auth', 'tenant', 'role:admin', 'csrf']);

$router->get('/admin/services', [ServiceController::class, 'index'], ['auth', 'tenant', 'role:admin']);
$router->post('/admin/services', [ServiceController::class, 'store'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/services/categories', [ServiceController::class, 'storeCategory'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/services/packages', [ServiceController::class, 'storePackage'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/services/{id}/update', [ServiceController::class, 'update'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/services/{id}/toggle-archive', [ServiceController::class, 'toggleArchive'], ['auth', 'tenant', 'role:admin', 'csrf']);

$router->get('/admin/staff', [StaffController::class, 'index'], ['auth', 'tenant', 'role:admin']);
$router->post('/admin/staff', [StaffController::class, 'store'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/staff/attendance', [StaffController::class, 'markAttendance'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/staff/leaves/{id}/decide', [StaffController::class, 'decideLeave'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->get('/admin/staff/{id}', [StaffController::class, 'show'], ['auth', 'tenant', 'role:admin']);
$router->post('/admin/staff/{id}/update', [StaffController::class, 'update'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/staff/{id}/shifts', [StaffController::class, 'saveShifts'], ['auth', 'tenant', 'role:admin', 'csrf']);

$router->get('/admin/inventory', [InventoryController::class, 'index'], ['auth', 'tenant', 'role:admin']);
$router->post('/admin/inventory/products', [InventoryController::class, 'storeProduct'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/inventory/adjust', [InventoryController::class, 'adjustStock'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/inventory/purchases', [InventoryController::class, 'recordPurchase'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/inventory/suppliers', [InventoryController::class, 'storeSupplier'], ['auth', 'tenant', 'role:admin', 'csrf']);

$router->get('/admin/memberships', [MembershipController::class, 'index'], ['auth', 'tenant', 'role:admin']);
$router->post('/admin/memberships/plans', [MembershipController::class, 'storePlan'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/memberships/assign', [MembershipController::class, 'assignMembership'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/memberships/loyalty', [MembershipController::class, 'adjustLoyalty'], ['auth', 'tenant', 'role:admin', 'csrf']);

$router->get('/admin/reports', [ReportController::class, 'index'], ['auth', 'tenant', 'role:admin']);
$router->get('/admin/expenses', [ExpenseController::class, 'index'], ['auth', 'tenant', 'role:admin']);
$router->post('/admin/expenses', [ExpenseController::class, 'store'], ['auth', 'tenant', 'role:admin', 'csrf']);

$router->get('/admin/commissions', [AdminCommissionController::class, 'index'], ['auth', 'tenant', 'role:admin']);
$router->post('/admin/commissions/rules', [AdminCommissionController::class, 'storeRule'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/commissions/settle', [AdminCommissionController::class, 'settleStaff'], ['auth', 'tenant', 'role:admin', 'csrf']);

$router->get('/admin/marketing', [MarketingController::class, 'index'], ['auth', 'tenant', 'role:admin']);
$router->post('/admin/marketing/campaigns', [MarketingController::class, 'storeCampaign'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/marketing/templates', [MarketingController::class, 'storeTemplate'], ['auth', 'tenant', 'role:admin', 'csrf']);

$router->get('/admin/settings', [SettingsController::class, 'index'], ['auth', 'tenant', 'role:admin']);
$router->post('/admin/settings', [SettingsController::class, 'update'], ['auth', 'tenant', 'role:admin', 'csrf']);
$router->post('/admin/settings/purge-demo', [SettingsController::class, 'purgeDemoData'], ['auth', 'tenant', 'role:admin', 'csrf']);

// Panel 2: Receptionist (accessible by Receptionist & Admin)
$router->get('/receptionist/calendar', [CalendarController::class, 'index'], ['auth', 'tenant', 'role:admin,receptionist']);
$router->get('/receptionist/calendar/events', [CalendarController::class, 'events'], ['auth', 'tenant', 'role:admin,receptionist']);
$router->post('/receptionist/appointments', [CalendarController::class, 'store'], ['auth', 'tenant', 'role:admin,receptionist', 'csrf']);
$router->post('/receptionist/appointments/{id}/status', [CalendarController::class, 'updateStatus'], ['auth', 'tenant', 'role:admin,receptionist', 'csrf']);
$router->post('/receptionist/appointments/{id}/reschedule', [CalendarController::class, 'reschedule'], ['auth', 'tenant', 'role:admin,receptionist', 'csrf']);

$router->get('/receptionist/queue', [QueueController::class, 'index'], ['auth', 'tenant', 'role:admin,receptionist']);
$router->get('/receptionist/queue/poll', [QueueController::class, 'poll'], ['auth', 'tenant', 'role:admin,receptionist']);
$router->post('/receptionist/queue', [QueueController::class, 'store'], ['auth', 'tenant', 'role:admin,receptionist', 'csrf']);
$router->post('/receptionist/queue/{id}/status', [QueueController::class, 'updateStatus'], ['auth', 'tenant', 'role:admin,receptionist', 'csrf']);

$router->get('/receptionist/customers', [CustomerQuickController::class, 'index'], ['auth', 'tenant', 'role:admin,receptionist']);
$router->post('/receptionist/customers', [CustomerQuickController::class, 'quickStore'], ['auth', 'tenant', 'role:admin,receptionist', 'csrf']);
$router->get('/receptionist/customers/lookup', [CustomerQuickController::class, 'lookup'], ['auth', 'tenant', 'role:admin,receptionist']);

$router->get('/receptionist/pos', [PosController::class, 'index'], ['auth', 'tenant', 'role:admin,receptionist']);
$router->post('/receptionist/pos/checkout', [PosController::class, 'checkout'], ['auth', 'tenant', 'role:admin,receptionist', 'csrf']);
$router->get('/receptionist/invoices', [PosController::class, 'invoices'], ['auth', 'tenant', 'role:admin,receptionist']);
$router->get('/receptionist/invoices/{id}/pdf', [PosController::class, 'downloadPdf'], ['auth', 'tenant', 'role:admin,receptionist']);
$router->get('/receptionist/invoices/{id}', [PosController::class, 'showInvoice'], ['auth', 'tenant', 'role:admin,receptionist']);
$router->post('/receptionist/invoices/{id}/payment', [PosController::class, 'recordPayment'], ['auth', 'tenant', 'role:admin,receptionist', 'csrf']);
$router->post('/receptionist/invoices/{id}/refund', [PosController::class, 'refund'], ['auth', 'tenant', 'role:admin,receptionist', 'csrf']);
$router->post('/receptionist/cash-reconciliation', [PosController::class, 'saveCashReconciliation'], ['auth', 'tenant', 'role:admin,receptionist', 'csrf']);

// Panel 3: Staff / Stylist
$router->get('/staff/dashboard', [StaffDashboardController::class, 'index'], ['auth', 'tenant', 'role:staff']);
$router->post('/staff/availability', [StaffDashboardController::class, 'updateAvailability'], ['auth', 'tenant', 'role:staff', 'csrf']);
$router->get('/staff/appointments', [StaffAppointmentController::class, 'index'], ['auth', 'tenant', 'role:staff']);
$router->post('/staff/appointments/{id}/start', [StaffAppointmentController::class, 'startService'], ['auth', 'tenant', 'role:staff', 'csrf']);
$router->post('/staff/appointments/{id}/consumption', [StaffAppointmentController::class, 'recordConsumption'], ['auth', 'tenant', 'role:staff', 'csrf']);
$router->post('/staff/appointments/{id}/complete', [StaffAppointmentController::class, 'completeService'], ['auth', 'tenant', 'role:staff', 'csrf']);
$router->post('/staff/appointments/{id}/issue', [StaffAppointmentController::class, 'reportIssue'], ['auth', 'tenant', 'role:staff', 'csrf']);
$router->get('/staff/commissions', [StaffCommissionController::class, 'index'], ['auth', 'tenant', 'role:staff']);

// Panel 4: Authenticated Customer Account
$router->get('/customer/account', [AccountController::class, 'index'], ['auth', 'tenant', 'role:customer']);
$router->post('/customer/appointments/{id}/cancel', [AccountController::class, 'cancelAppointment'], ['auth', 'tenant', 'role:customer', 'csrf']);
$router->post('/customer/appointments/{id}/reschedule', [AccountController::class, 'rescheduleAppointment'], ['auth', 'tenant', 'role:customer', 'csrf']);
$router->post('/customer/appointments/{id}/feedback', [AccountController::class, 'submitFeedback'], ['auth', 'tenant', 'role:customer', 'csrf']);
$router->get('/customer/invoices/{id}/pdf', [AccountController::class, 'downloadInvoicePdf'], ['auth', 'tenant', 'role:customer']);
$router->get('/customer/invoices/{id}', [AccountController::class, 'viewInvoice'], ['auth', 'tenant', 'role:customer']);
