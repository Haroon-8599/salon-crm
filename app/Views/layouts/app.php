<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="base-url" content="<?= e(base_url()) ?>">
    <title><?= e(($title ?? 'Dashboard') . ' — ' . ($brand['brand_name'] ?? 'Salon CRM')) ?></title>
    <link rel="icon" href="<?= e(media_url($brand['favicon_path'] ?? null, 'images/brand/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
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
<body>
<div class="app-shell">
    <?= \App\Core\View::partial('partials/sidebar', compact('brand', 'authUser')) ?>
    <div id="sidebarBackdrop" class="sidebar-backdrop"></div>

    <div class="app-main">
        <?= \App\Core\View::partial('partials/topbar', [
            'brand'               => $brand,
            'authUser'            => $authUser,
            'title'               => $title ?? 'Dashboard',
            'breadcrumbs'         => $breadcrumbs ?? [],
            'unreadNotifications' => $unreadNotifications ?? ['count' => 0, 'items' => []],
        ]) ?>

        <main class="app-content">
            <?php if (!empty($breadcrumbs)): ?>
                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb small mb-0">
                        <?php foreach ($breadcrumbs as $idx => $bc): ?>
                            <?php if ($idx === count($breadcrumbs) - 1 || empty($bc['url'])): ?>
                                <li class="breadcrumb-item active" aria-current="page"><?= e($bc['label']) ?></li>
                            <?php else: ?>
                                <li class="breadcrumb-item"><a href="<?= e(base_url($bc['url'])) ?>"><?= e($bc['label']) ?></a></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ol>
                </nav>
            <?php endif; ?>

            <?= \App\Core\View::partial('partials/flash', ['flashes' => $flashes ?? []]) ?>

            <?= $content ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lucide@0.441.0/dist/umd/lucide.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.12.4/dist/sweetalert2.all.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="<?= e(asset_url('js/app.js')) ?>"></script>
<?= $scriptsExtra ?? '' ?>
</body>
</html>
