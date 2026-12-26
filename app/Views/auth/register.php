<div class="mb-4">
    <h2 class="h4 fw-bold mb-1">Create Customer Account</h2>
    <p class="text-muted small mb-0">Book appointments online, track loyalty points and manage visits.</p>
</div>

<form method="post" action="<?= e(base_url('/register')) ?>">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="full_name" class="form-label fw-medium small">Full Name</label>
        <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e(old('full_name')) ?>" placeholder="Aarav Sharma" required>
    </div>
    <div class="mb-3">
        <label for="phone" class="form-label fw-medium small">Mobile Number</label>
        <input type="tel" class="form-control" id="phone" name="phone" value="<?= e(old('phone')) ?>" placeholder="9876543210" required>
    </div>
    <div class="mb-3">
        <label for="email" class="form-label fw-medium small">Email Address</label>
        <input type="email" class="form-control" id="email" name="email" value="<?= e(old('email')) ?>" placeholder="you@example.com" required>
    </div>
    <div class="mb-3">
        <label for="password" class="form-label fw-medium small">Password</label>
        <input type="password" class="form-control" id="password" name="password" minlength="8" placeholder="Minimum 8 characters" required>
    </div>
    <button type="submit" class="btn btn-primary w-100 py-2">Create Account</button>
</form>

<div class="text-center mt-4 small text-muted">
    Already have an account? <a href="<?= e(base_url('/login')) ?>" class="fw-semibold">Sign in</a>
</div>
