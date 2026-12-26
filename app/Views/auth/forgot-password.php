<div class="mb-4">
    <h2 class="h4 fw-bold mb-1">Reset Password</h2>
    <p class="text-muted small mb-0">Enter your registered email address and we will send a password reset link.</p>
</div>

<form method="post" action="<?= e(base_url('/forgot-password')) ?>">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="email" class="form-label fw-medium small">Email Address</label>
        <input type="email" class="form-control" id="email" name="email" placeholder="you@example.com" required autofocus>
    </div>
    <button type="submit" class="btn btn-primary w-100 py-2">Send Reset Link</button>
</form>

<div class="text-center mt-4 small text-muted">
    Remembered your password? <a href="<?= e(base_url('/login')) ?>" class="fw-semibold">Back to sign in</a>
</div>
