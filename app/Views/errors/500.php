<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 — Server Error</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
<div class="text-center p-4" style="max-width:480px;">
    <div class="display-4 fw-bold text-warning mb-2">500</div>
    <h1 class="h4 fw-bold mb-2">Something Went Wrong</h1>
    <p class="text-muted mb-4"><?= e($message ?? 'An unexpected server error occurred.') ?></p>
    <a href="<?= e(base_url('/')) ?>" class="btn btn-primary px-4">Back to Home</a>
</div>
</body>
</html>
