<?php
$map = [
    'success' => 'alert-success',
    'error'   => 'alert-danger',
    'warning' => 'alert-warning',
    'info'    => 'alert-info',
];
foreach ($flashes ?? [] as $type => $msg):
    $cls = $map[$type] ?? 'alert-info';
?>
    <div class="alert <?= $cls ?> alert-dismissible fade show shadow-sm border-0 mb-3" role="alert">
        <?= e($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endforeach; ?>
