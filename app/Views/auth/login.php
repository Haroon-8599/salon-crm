<div class="mb-4">
    <h2 class="h4 fw-bold mb-1">Sign in to your account</h2>
    <p class="text-muted small mb-0">Access your salon workspace or customer portal.</p>
</div>

<form method="post" action="<?= e(base_url('/login')) ?>" class="needs-validation">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="email" class="form-label fw-medium small">Email Address</label>
        <input type="email" class="form-control" id="email" name="email" value="<?= e(old('email')) ?>" placeholder="you@example.com" required autofocus>
    </div>
    <div class="mb-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <label for="password" class="form-label fw-medium small mb-0">Password</label>
            <a href="<?= e(base_url('/forgot-password')) ?>" class="small text-decoration-none">Forgot password?</a>
        </div>
        <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
    </div>
    <button type="submit" class="btn btn-primary w-100 py-2">Sign In</button>
</form>

<div class="text-center mt-4 small text-muted">
    New customer? <a href="<?= e(base_url('/register')) ?>" class="fw-semibold">Create a customer account</a>
</div>

<?php if (is_demo_mode() && !empty($brand['is_demo'])): ?>
<div class="mt-4 p-3 rounded-3 border bg-light">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="fw-bold small text-dark">Demonstration Environment</span>
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Demo Mode</span>
    </div>
    <p class="text-muted mb-2" style="font-size:0.76rem;">
        Click a role below to pre-fill the demonstration account email, then sign in with the demo password documented in <code>database/DEMO_CREDENTIALS.md</code> (disabled automatically in production).
    </p>
    <div class="d-flex flex-wrap gap-1">
        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" style="font-size:0.74rem;" onclick="fillDemoEmail('owner@thestylestudio.demo')">Owner</button>
        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" style="font-size:0.74rem;" onclick="fillDemoEmail('reception1@thestylestudio.demo')">Receptionist</button>
        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" style="font-size:0.74rem;" onclick="fillDemoEmail('stylist1@thestylestudio.demo')">Stylist</button>
        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" style="font-size:0.74rem;" onclick="fillDemoEmail('customer1@thestylestudio.demo')">Customer</button>
    </div>
</div>
<script>
function fillDemoEmail(email) {
    const emailEl = document.getElementById('email');
    const passEl = document.getElementById('password');
    if (emailEl) emailEl.value = email;
    if (passEl) passEl.focus();
}
</script>
<?php endif; ?>
