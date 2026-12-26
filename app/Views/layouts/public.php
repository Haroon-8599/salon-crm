<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="base-url" content="<?= e(base_url()) ?>">
    <title><?= e(($title ?? ($brand['brand_name'] ?? 'Salon CRM')) . ' — ' . ($brand['brand_name'] ?? 'Salon CRM')) ?></title>
    <link rel="icon" href="<?= e(media_url($brand['favicon_path'] ?? null, 'images/brand/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(asset_url('css/app.css')) ?>" rel="stylesheet">
    <style>
        :root {
            --brand-primary: <?= e($brand['primary_color'] ?? '#6D28D9') ?>;
            --brand-secondary: <?= e($brand['secondary_color'] ?? '#EC4899') ?>;
            --brand-accent: <?= e($brand['accent_color'] ?? '#14B8A6') ?>;
        }
    </style>
    <?= $headExtra ?? '' ?>
</head>
<body class="bg-white">
<header id="publicNavbar" class="sticky-top border-bottom public-navbar">
    <nav class="navbar navbar-expand-lg py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= e(base_url('/')) ?>">
                <img src="<?= e(media_url($brand['logo_path'] ?? null, 'images/brand/logo-default.svg')) ?>" alt="<?= e($brand['brand_name']) ?>" width="38" height="38" class="rounded-3 object-fit-cover">
                <span><?= e($brand['brand_name'] ?? 'Salon CRM') ?></span>
            </a>

            <div class="d-flex align-items-center gap-2 d-lg-none">
                <a href="<?= e(base_url('/book')) ?>" class="btn btn-primary btn-sm px-3">Book</a>
                <button class="navbar-toggler border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobilePublicDrawer" aria-controls="mobilePublicDrawer" aria-label="Open navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>

            <div class="collapse navbar-collapse" id="publicNavDesktop">
                <ul class="navbar-nav mx-auto gap-lg-2 align-items-lg-center">
                    <li class="nav-item"><a class="nav-link fw-medium" href="<?= e(base_url('/')) ?>">Home</a></li>
                    <li class="nav-item"><a class="nav-link fw-medium" href="<?= e(base_url('/services')) ?>">Services</a></li>
                    <li class="nav-item"><a class="nav-link fw-medium" href="<?= e(base_url('/#stylists')) ?>">Our Stylists</a></li>
                    <li class="nav-item"><a class="nav-link fw-medium" href="<?= e(base_url('/#memberships')) ?>">Memberships</a></li>
                    <li class="nav-item"><a class="nav-link fw-medium" href="<?= e(base_url('/#about')) ?>">About Us</a></li>
                    <li class="nav-item"><a class="nav-link fw-medium" href="<?= e(base_url('/#contact')) ?>">Contact</a></li>
                    <li class="nav-item"><a class="nav-link fw-medium" href="<?= e(base_url('/customer/account')) ?>">My Bookings</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($authUser): ?>
                        <a href="<?= e(base_url(\App\Services\AuthService::homePathForRole($authUser['role_slug']))) ?>" class="btn btn-outline-primary btn-sm">
                            Portal (<?= e(explode(' ', $authUser['full_name'])[0]) ?>)
                        </a>
                    <?php else: ?>
                        <a href="<?= e(base_url('/login')) ?>" class="btn btn-light border btn-sm fw-medium">Sign In</a>
                    <?php endif; ?>
                    <a href="<?= e(base_url('/book')) ?>" class="btn btn-primary btn-sm px-3 fw-semibold">Book Appointment</a>
                </div>
            </div>
        </div>
    </nav>
</header>

<!-- Smooth Mobile Navigation Drawer -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="mobilePublicDrawer" aria-labelledby="mobileDrawerLabel">
    <div class="offcanvas-header border-bottom">
        <div class="d-flex align-items-center gap-2">
            <img src="<?= e(media_url($brand['logo_path'] ?? null, 'images/brand/logo-default.svg')) ?>" alt="Logo" width="32" height="32" class="rounded-3 object-fit-cover">
            <h5 class="offcanvas-title fw-bold mb-0" id="mobileDrawerLabel"><?= e($brand['brand_name'] ?? 'Salon CRM') ?></h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column gap-2">
        <a class="btn btn-light text-start fw-medium" href="<?= e(base_url('/')) ?>">Home</a>
        <a class="btn btn-light text-start fw-medium" href="<?= e(base_url('/services')) ?>">Services</a>
        <a class="btn btn-light text-start fw-medium" href="<?= e(base_url('/#stylists')) ?>">Our Stylists</a>
        <a class="btn btn-light text-start fw-medium" href="<?= e(base_url('/#memberships')) ?>">Memberships</a>
        <a class="btn btn-light text-start fw-medium" href="<?= e(base_url('/#about')) ?>">About Us</a>
        <a class="btn btn-light text-start fw-medium" href="<?= e(base_url('/#contact')) ?>">Contact</a>
        <a class="btn btn-light text-start fw-medium" href="<?= e(base_url('/queue-display')) ?>">Live Queue</a>
        <a class="btn btn-light text-start fw-medium" href="<?= e(base_url('/customer/account')) ?>">My Bookings</a>
        <hr>
        <a href="<?= e(base_url('/book')) ?>" class="btn btn-primary fw-semibold py-2">Book Appointment</a>
        <?php if ($authUser): ?>
            <a href="<?= e(base_url(\App\Services\AuthService::homePathForRole($authUser['role_slug']))) ?>" class="btn btn-outline-primary">Open My Portal</a>
        <?php else: ?>
            <a href="<?= e(base_url('/login')) ?>" class="btn btn-outline-secondary">Sign In</a>
        <?php endif; ?>
    </div>
</div>

<main>
    <?php if (!empty($flashes)): ?>
        <div class="container mt-3">
            <?= \App\Core\View::partial('partials/flash', ['flashes' => $flashes ?? []]) ?>
        </div>
    <?php endif; ?>
    <?= $content ?>
</main>

<footer class="bg-dark text-light py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <img src="<?= e(media_url($brand['logo_path'] ?? null, 'images/brand/logo-default.svg')) ?>" alt="Logo" width="36" height="36" class="rounded-3 bg-white p-1 object-fit-cover">
                    <span class="fw-bold fs-5"><?= e($brand['brand_name'] ?? 'Salon CRM') ?></span>
                </div>
                <p class="text-secondary small mb-3"><?= e($brand['about_text'] ?? '') ?></p>
                <div class="d-flex gap-2">
                    <?php if (!empty($brand['instagram_url'])): ?>
                        <a href="<?= e($brand['instagram_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light">Instagram</a>
                    <?php endif; ?>
                    <?php if (!empty($brand['facebook_url'])): ?>
                        <a href="<?= e($brand['facebook_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light">Facebook</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="fw-bold mb-3">Explore</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2">
                    <li><a href="<?= e(base_url('/services')) ?>" class="text-secondary text-decoration-none">Service Menu</a></li>
                    <li><a href="<?= e(base_url('/book')) ?>" class="text-secondary text-decoration-none">Online Booking</a></li>
                    <li><a href="<?= e(base_url('/customer/account')) ?>" class="text-secondary text-decoration-none">My Bookings</a></li>
                    <li><a href="<?= e(base_url('/queue-display')) ?>" class="text-secondary text-decoration-none">Live Queue</a></li>
                    <li><a href="<?= e(base_url('/login')) ?>" class="text-secondary text-decoration-none">Team &amp; Client Login</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h6 class="fw-bold mb-3">Opening Hours</h6>
                <div class="small text-secondary">
                    <div>Open Daily: <?= e(format_time($brand['opening_time'] ?? '09:30:00')) ?> – <?= e(format_time($brand['closing_time'] ?? '21:00:00')) ?></div>
                    <div class="mt-2"><?= e($brand['cancellation_policy_text'] ?? '') ?></div>
                </div>
            </div>
            <div class="col-lg-3">
                <h6 class="fw-bold mb-3">Visit Us</h6>
                <div class="small text-secondary d-flex flex-column gap-1">
                    <div><?= e($brand['address_line1'] ?? '') ?> <?= e($brand['address_line2'] ?? '') ?></div>
                    <div><?= e(trim(($brand['city'] ?? '') . ', ' . ($brand['state'] ?? '') . ' ' . ($brand['postal_code'] ?? ''), ', ')) ?></div>
                    <div class="mt-1">Phone: <?= e($brand['phone'] ?? '') ?></div>
                    <div>Email: <?= e($brand['email'] ?? '') ?></div>
                </div>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center small text-secondary">
            <span>&copy; <?= date('Y') ?> <?= e($brand['brand_name'] ?? 'Salon CRM') ?>. All rights reserved.</span>
            <?php if (!empty($brand['is_demo']) || is_demo_mode()): ?>
                <span class="badge bg-secondary-subtle text-dark">Demo Environment</span>
            <?php endif; ?>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lucide@0.441.0/dist/umd/lucide.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.12.4/dist/sweetalert2.all.min.js"></script>
<script src="<?= e(asset_url('js/app.js')) ?>"></script>
<?= $scriptsExtra ?? '' ?>
</body>
</html>
