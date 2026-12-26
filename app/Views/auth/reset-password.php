<div class="mb-4">
    <h2 class="h4 fw-bold mb-1">Set New Password</h2>
    <p class="text-muted small mb-0">Choose a strong password of at least 8 characters.</p>
</div>

<form method="post" action="<?= e(base_url('/reset-password')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
    <div class="mb-3">
        <label for="password" class="form-label fw-medium small">New Password</label>
        <input type="password" class="form-control" id="password" name="password" minlength="8" required autofocus>
    </div>
    <div class="mb-3">
        <label for="password_confirmation" class="form-label fw-medium small">Confirm Password</label>
        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" required>
    </div>
    <button type="submit" class="btn btn-primary w-100 py-2">Update Password</button>
</form>
