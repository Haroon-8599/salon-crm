<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="base-url" content="<?= e(base_url()) ?>">
    <title><?= e(($title ?? 'Sign In') . ' — ' . ($brand['brand_name'] ?? 'Salon CRM')) ?></title>
    <link rel="icon" href="<?= e(media_url($brand['favicon_path'] ?? null, 'images/brand/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(asset_url('css/app.css')) ?>" rel="stylesheet">
    <style>
        :root {
            --brand-primary: <?= e($brand['primary_color'] ?? '#6D28D9') ?>;
            --brand-secondary: <?= e($brand['secondary_color'] ?? '#EC4899') ?>;
            --brand-accent: <?= e($brand['accent_color'] ?? '#14B8A6') ?>;
        }
        .auth-split {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }
        .auth-visual {
            background: linear-gradient(135deg, rgba(30,41,59,0.78), rgba(109,40,217,0.72)),
                        url('<?= e(media_url($brand['hero_banner_path'] ?? null, 'images/salon/hero-salon.webp')) ?>') center/cover no-repeat;
            color: #fff;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .auth-panel {
            background: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .auth-box {
            width: 100%;
            max-width: 440px;
        }
        @media (max-width: 991.98px) {
            .auth-split { grid-template-columns: 1fr; }
            .auth-visual { display: none; }
        }
    </style>
</head>
<body>
<div class="auth-split">
    <div class="auth-visual">
        <div class="d-flex align-items-center gap-3">
            <img src="<?= e(media_url($brand['logo_path'] ?? null, 'images/brand/logo-default.svg')) ?>" alt="<?= e($brand['brand_name'] ?? 'Salon CRM') ?>" width="44" height="44" class="rounded-3 bg-white p-1 object-fit-cover">
            <div>
                <div class="fw-bold fs-5"><?= e($brand['brand_name'] ?? 'Salon CRM') ?></div>
                <div class="small opacity-75"><?= e($brand['tagline'] ?? 'Salon Management Platform') ?></div>
            </div>
        </div>
        <div>
            <span class="badge bg-white text-dark mb-3 px-3 py-2 rounded-pill fw-semibold">
                <?= !empty($brand['is_demo']) || is_demo_mode() ? 'Demonstration Salon Workspace' : 'Client & Team Portal' ?>
            </span>
            <h1 class="h2 fw-bold mb-3">Seamless Appointments, Billing &amp; Beauty Care</h1>
            <p class="opacity-90 mb-0"><?= e($brand['about_text'] ?? '') ?></p>
        </div>
        <div class="small opacity-75">
            <?php if (!empty($brand['address_line1'])): ?>
                <?= e($brand['address_line1']) ?><?= !empty($brand['city']) ? ', ' . e($brand['city']) : '' ?>
                &bull;
            <?php endif; ?>
            <?= e($brand['phone'] ?? '') ?>
        </div>
    </div>

    <div class="auth-panel">
        <div class="auth-box">
            <div class="d-flex align-items-center justify-content-between mb-4">
                <a href="<?= e(base_url('/')) ?>" class="d-inline-flex align-items-center gap-2 text-decoration-none text-dark">
                    <img src="<?= e(media_url($brand['logo_path'] ?? null, 'images/brand/logo-default.svg')) ?>" alt="Logo" width="36" height="36" class="rounded-3 object-fit-cover">
                    <span class="fw-bold fs-5"><?= e($brand['brand_name'] ?? 'Salon CRM') ?></span>
                </a>
                <a href="<?= e(base_url('/')) ?>" class="btn btn-sm btn-light border">Back to Website</a>
            </div>

            <?= \App\Core\View::partial('partials/flash', ['flashes' => $flashes ?? []]) ?>

            <?= $content ?>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lucide@0.441.0/dist/umd/lucide.min.js"></script>
<script>if (window.lucide) lucide.createIcons();</script>
</body>
</html>
