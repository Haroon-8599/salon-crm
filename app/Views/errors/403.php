<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Access Denied</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
<div class="text-center p-4">
    <div class="display-4 fw-bold text-danger mb-2">403</div>
    <h1 class="h4 fw-bold mb-2">Access Denied</h1>
    <p class="text-muted mb-4">You do not have permission to access this panel or resource.</p>
    <a href="<?= e(base_url('/login')) ?>" class="btn btn-primary px-4">Go to Sign In</a>
</div>
</body>
</html>
