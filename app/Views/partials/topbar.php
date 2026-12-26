<?php
$notifCount = (int) ($unreadNotifications['count'] ?? 0);
$notifItems = $unreadNotifications['items'] ?? [];
$initials = '';
foreach (explode(' ', trim($authUser['full_name'] ?? 'User')) as $part) {
    if ($part !== '') {
        $initials .= strtoupper($part[0]);
    }
}
$initials = substr($initials, 0, 2) ?: 'U';
?>
<header class="app-topbar">
    <div class="d-flex align-items-center gap-2 flex-grow-1">
        <button id="sidebarToggleMobile" class="btn btn-light border btn-sm d-lg-none" type="button" aria-label="Open menu">
            <i data-lucide="menu" style="width:18px;height:18px;"></i>
        </button>
        <button id="sidebarToggleDesktop" class="btn btn-light border btn-sm d-none d-lg-inline-flex" type="button" aria-label="Toggle sidebar">
            <i data-lucide="panel-left" style="width:18px;height:18px;"></i>
        </button>

        <?php if (in_array($authUser['role_slug'] ?? '', ['admin', 'receptionist'], true)): ?>
            <div class="global-search-wrap d-none d-md-block ms-2">
                <i data-lucide="search" class="global-search-icon" style="width:16px;height:16px;"></i>
                <input id="globalSearchInput" type="search" class="form-control global-search-input" placeholder="Search customers, bookings, services... (Ctrl+K)" autocomplete="off">
                <div id="globalSearchResults" class="global-search-results"></div>
            </div>
        <?php else: ?>
            <h1 class="h6 fw-bold mb-0 ms-2"><?= e($title ?? 'Workspace') ?></h1>
        <?php endif; ?>
    </div>

    <div class="d-flex align-items-center gap-2">
        <?php if (!empty($brand['is_demo']) || is_demo_mode()): ?>
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle d-none d-sm-inline-flex align-items-center gap-1 px-2 py-1">
                Demo Environment
            </span>
        <?php endif; ?>

        <?php if (in_array($authUser['role_slug'] ?? '', ['admin', 'receptionist'], true)): ?>
            <a href="<?= e(base_url('/receptionist/pos')) ?>" class="btn btn-sm btn-outline-primary d-none d-sm-inline-flex align-items-center gap-1">
                <i data-lucide="plus" style="width:15px;height:15px;"></i> Quick Bill
            </a>
        <?php endif; ?>

        <!-- Notification Centre -->
        <div class="dropdown">
            <button class="btn btn-light border btn-sm position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                <i data-lucide="bell" style="width:18px;height:18px;"></i>
                <?php if ($notifCount > 0): ?>
                    <span id="notifUnreadBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;">
                        <?= $notifCount > 9 ? '9+' : $notifCount ?>
                    </span>
                <?php endif; ?>
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-sm p-0" style="width:320px;max-height:380px;overflow-y:auto;">
                <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
                    <span class="fw-bold small">Notifications</span>
                    <?php if ($notifCount > 0): ?>
                        <a href="#" id="markAllNotifReadBtn" class="small text-decoration-none">Mark all read</a>
                    <?php endif; ?>
                </div>
                <?php if (empty($notifItems)): ?>
                    <div class="p-3 text-center text-muted small">All caught up! No unread alerts.</div>
                <?php else: ?>
                    <?php foreach ($notifItems as $n): ?>
                        <a href="<?= e($n['link_url'] ? base_url($n['link_url']) : '#') ?>" class="dropdown-item py-2 px-3 border-bottom notif-item-unread bg-light text-wrap">
                            <div class="fw-semibold small"><?= e($n['title']) ?></div>
                            <div class="text-muted" style="font-size:0.76rem;"><?= e($n['message']) ?></div>
                            <div class="text-secondary mt-1" style="font-size:0.7rem;"><?= e(format_date($n['created_at'], 'd M, h:i A')) ?></div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- User Profile Dropdown -->
        <div class="dropdown">
            <button class="btn btn-light border btn-sm d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="avatar-circle" style="width:26px;height:26px;font-size:0.7rem;"><?= e($initials) ?></span>
                <span class="d-none d-md-inline fw-medium small"><?= e($authUser['full_name'] ?? 'User') ?></span>
                <i data-lucide="chevron-down" style="width:14px;height:14px;"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-semibold small"><?= e($authUser['full_name'] ?? '') ?></div>
                    <div class="text-muted" style="font-size:0.75rem;"><?= e($authUser['email'] ?? '') ?></div>
                    <span class="badge bg-brand-soft text-brand-primary mt-1"><?= e($authUser['role_name'] ?? '') ?></span>
                </li>
                <?php if (($authUser['role_slug'] ?? '') === 'admin'): ?>
                    <li><a class="dropdown-item small py-2" href="<?= e(base_url('/admin/settings')) ?>">Branding &amp; Settings</a></li>
                <?php endif; ?>
                <li><a class="dropdown-item small py-2" href="<?= e(base_url('/')) ?>" target="_blank">View Public Portal</a></li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <form method="post" action="<?= e(base_url('/logout')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="dropdown-item small py-2 text-danger">Sign Out</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
