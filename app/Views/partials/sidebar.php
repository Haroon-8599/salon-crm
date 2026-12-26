<?php
$role = $authUser['role_slug'] ?? '';
?>
<aside id="appSidebar" class="app-sidebar">
    <div class="sidebar-brand">
        <img src="<?= e(media_url($brand['logo_path'] ?? null, 'images/brand/logo-default.svg')) ?>" alt="<?= e($brand['brand_name'] ?? 'Salon CRM') ?>" class="brand-logo">
        <div class="brand-text overflow-hidden">
            <div class="brand-name"><?= e($brand['brand_name'] ?? 'Salon CRM') ?></div>
            <div class="brand-role-tag"><?= e($authUser['role_name'] ?? 'Workspace') ?></div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if ($role === 'admin'): ?>
            <div class="nav-section-title">Overview</div>
            <a href="<?= e(base_url('/admin/dashboard')) ?>" class="sidebar-link <?= is_active_nav('/admin/dashboard') ?>">
                <i data-lucide="layout-dashboard"></i><span class="nav-label">Business Dashboard</span>
            </a>
            <a href="<?= e(base_url('/admin/reports')) ?>" class="sidebar-link <?= is_active_nav('/admin/reports') ?>">
                <i data-lucide="bar-chart-3"></i><span class="nav-label">Sales &amp; Analytics</span>
            </a>

            <div class="nav-section-title">Clients &amp; Front Desk</div>
            <a href="<?= e(base_url('/admin/customers')) ?>" class="sidebar-link <?= is_active_nav('/admin/customers') ?>">
                <i data-lucide="users"></i><span class="nav-label">Customer CRM</span>
            </a>
            <a href="<?= e(base_url('/receptionist/calendar')) ?>" class="sidebar-link <?= is_active_nav('/receptionist/calendar') ?>">
                <i data-lucide="calendar"></i><span class="nav-label">Appointments</span>
            </a>
            <a href="<?= e(base_url('/receptionist/queue')) ?>" class="sidebar-link <?= is_active_nav('/receptionist/queue') ?>">
                <i data-lucide="list-ordered"></i><span class="nav-label">Walk-in Queue</span>
            </a>
            <a href="<?= e(base_url('/receptionist/pos')) ?>" class="sidebar-link <?= is_active_nav('/receptionist/pos') ?>">
                <i data-lucide="receipt"></i><span class="nav-label">POS Billing</span>
            </a>

            <div class="nav-section-title">Operations</div>
            <a href="<?= e(base_url('/admin/services')) ?>" class="sidebar-link <?= is_active_nav('/admin/services') ?>">
                <i data-lucide="scissors"></i><span class="nav-label">Services &amp; Pricing</span>
            </a>
            <a href="<?= e(base_url('/admin/staff')) ?>" class="sidebar-link <?= is_active_nav('/admin/staff') ?>">
                <i data-lucide="user-check"></i><span class="nav-label">Staff &amp; Attendance</span>
            </a>
            <a href="<?= e(base_url('/admin/commissions')) ?>" class="sidebar-link <?= is_active_nav('/admin/commissions') ?>">
                <i data-lucide="badge-percent"></i><span class="nav-label">Commissions</span>
            </a>
            <a href="<?= e(base_url('/admin/inventory')) ?>" class="sidebar-link <?= is_active_nav('/admin/inventory') ?>">
                <i data-lucide="package"></i><span class="nav-label">Inventory &amp; Stock</span>
            </a>
            <a href="<?= e(base_url('/admin/expenses')) ?>" class="sidebar-link <?= is_active_nav('/admin/expenses') ?>">
                <i data-lucide="wallet"></i><span class="nav-label">Expenses</span>
            </a>

            <div class="nav-section-title">Growth &amp; Settings</div>
            <a href="<?= e(base_url('/admin/memberships')) ?>" class="sidebar-link <?= is_active_nav('/admin/memberships') ?>">
                <i data-lucide="crown"></i><span class="nav-label">Memberships &amp; Loyalty</span>
            </a>
            <a href="<?= e(base_url('/admin/marketing')) ?>" class="sidebar-link <?= is_active_nav('/admin/marketing') ?>">
                <i data-lucide="megaphone"></i><span class="nav-label">Marketing &amp; Alerts</span>
            </a>
            <a href="<?= e(base_url('/admin/settings')) ?>" class="sidebar-link <?= is_active_nav('/admin/settings') ?>">
                <i data-lucide="settings"></i><span class="nav-label">Branding &amp; Settings</span>
            </a>

        <?php elseif ($role === 'receptionist'): ?>
            <div class="nav-section-title">Front Desk</div>
            <a href="<?= e(base_url('/receptionist/calendar')) ?>" class="sidebar-link <?= is_active_nav('/receptionist/calendar') ?>">
                <i data-lucide="calendar"></i><span class="nav-label">Appointment Calendar</span>
            </a>
            <a href="<?= e(base_url('/receptionist/queue')) ?>" class="sidebar-link <?= is_active_nav('/receptionist/queue') ?>">
                <i data-lucide="list-ordered"></i><span class="nav-label">Walk-in Queue</span>
            </a>
            <a href="<?= e(base_url('/receptionist/customers')) ?>" class="sidebar-link <?= is_active_nav('/receptionist/customers') ?>">
                <i data-lucide="user-plus"></i><span class="nav-label">Customer Desk</span>
            </a>
            <a href="<?= e(base_url('/receptionist/pos')) ?>" class="sidebar-link <?= is_active_nav('/receptionist/pos') ?>">
                <i data-lucide="receipt"></i><span class="nav-label">POS Billing</span>
            </a>
            <a href="<?= e(base_url('/receptionist/invoices')) ?>" class="sidebar-link <?= is_active_nav('/receptionist/invoices') ?>">
                <i data-lucide="file-text"></i><span class="nav-label">Invoices &amp; Cash</span>
            </a>

        <?php elseif ($role === 'staff'): ?>
            <div class="nav-section-title">Stylist Workspace</div>
            <a href="<?= e(base_url('/staff/dashboard')) ?>" class="sidebar-link <?= is_active_nav('/staff/dashboard') ?>">
                <i data-lucide="layout-dashboard"></i><span class="nav-label">My Dashboard</span>
            </a>
            <a href="<?= e(base_url('/staff/appointments')) ?>" class="sidebar-link <?= is_active_nav('/staff/appointments') ?>">
                <i data-lucide="calendar-check"></i><span class="nav-label">Assigned Services</span>
            </a>
            <a href="<?= e(base_url('/staff/commissions')) ?>" class="sidebar-link <?= is_active_nav('/staff/commissions') ?>">
                <i data-lucide="indian-rupee"></i><span class="nav-label">My Commissions</span>
            </a>

        <?php elseif ($role === 'customer'): ?>
            <div class="nav-section-title">Client Portal</div>
            <a href="<?= e(base_url('/customer/account')) ?>" class="sidebar-link <?= is_active_nav('/customer/account') ?>">
                <i data-lucide="calendar-heart"></i><span class="nav-label">My Bookings</span>
            </a>
            <a href="<?= e(base_url('/book')) ?>" class="sidebar-link <?= is_active_nav('/book') ?>">
                <i data-lucide="plus-circle"></i><span class="nav-label">Book Appointment</span>
            </a>
            <a href="<?= e(base_url('/services')) ?>" class="sidebar-link <?= is_active_nav('/services') ?>">
                <i data-lucide="sparkles"></i><span class="nav-label">Service Menu</span>
            </a>
        <?php endif; ?>

        <div class="nav-section-title">Portal</div>
        <a href="<?= e(base_url('/')) ?>" class="sidebar-link" target="_blank">
            <i data-lucide="globe"></i><span class="nav-label">Public Booking Site</span>
        </a>
    </nav>

    <div class="p-3 border-top sidebar-footer-info small text-muted">
        <div class="d-flex align-items-center justify-content-between">
            <span><?= e(format_time($brand['opening_time'] ?? '09:30:00')) ?> – <?= e(format_time($brand['closing_time'] ?? '21:00:00')) ?></span>
            <?php if (!empty($brand['is_demo']) || is_demo_mode()): ?>
                <span class="badge bg-warning-subtle text-warning-emphasis">Demo</span>
            <?php endif; ?>
        </div>
    </div>
</aside>
