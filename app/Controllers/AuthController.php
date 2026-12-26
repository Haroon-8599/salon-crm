<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Helpers\AuditLogger;
use App\Helpers\Validator;
use App\Services\AuthService;

class AuthController extends Controller
{
    public function showLogin(Request $request): void
    {
        if ($user = $this->authUser()) {
            $this->redirect(AuthService::homePathForRole($user['role_slug']));
        }

        $this->view('auth/login', [
            'title' => 'Sign In',
        ], 'layouts/auth');
    }

    public function login(Request $request): void
    {
        $validator = new Validator();
        $clean = $validator->validate($request->all(), [
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            Session::flashInput($request->all());
            $this->flash('error', $validator->firstError());
            $this->redirect('/login');
        }

        $auth = new AuthService();
        $result = $auth->attemptLogin($clean['email'], $clean['password'], $request->ip());

        if (!$result['ok']) {
            Session::flashInput($request->all());
            $this->flash('error', $result['message']);
            $this->redirect('/login');
        }

        $this->flash('success', 'Welcome back, ' . $result['user']['full_name'] . '!');
        $this->redirect(AuthService::homePathForRole($result['user']['role_slug']));
    }

    public function showRegister(Request $request): void
    {
        if ($user = $this->authUser()) {
            $this->redirect(AuthService::homePathForRole($user['role_slug']));
        }

        $this->view('auth/register', [
            'title' => 'Create Customer Account',
        ], 'layouts/auth');
    }

    public function register(Request $request): void
    {
        $validator = new Validator();
        $clean = $validator->validate($request->all(), [
            'full_name' => 'required|min:2|max:120',
            'phone'     => 'required|phone',
            'email'     => 'required|email',
            'password'  => 'required|min:8|max:100',
        ]);

        if ($validator->fails()) {
            Session::flashInput($request->all());
            $this->flash('error', $validator->firstError());
            $this->redirect('/register');
        }

        $auth = new AuthService();
        $res = $auth->registerCustomer($this->salonId(), $clean);

        if (!$res['ok']) {
            Session::flashInput($request->all());
            $this->flash('error', $res['message']);
            $this->redirect('/register');
        }

        $auth->attemptLogin($clean['email'], $clean['password'], $request->ip(), $this->salonId());
        $this->flash('success', 'Your customer account has been created!');
        $this->redirect('/customer/account');
    }

    public function logout(Request $request): void
    {
        $user = $this->authUser();
        if ($user) {
            AuditLogger::log((int) $user['salon_id'], 'logout', 'user', (int) $user['id'], null, null, (int) $user['id']);
        }
        Session::destroy();
        Session::start();
        $this->flash('success', 'You have been signed out securely.');
        $this->redirect('/login');
    }

    public function showForgotPassword(Request $request): void
    {
        $this->view('auth/forgot-password', [
            'title' => 'Reset Password',
        ], 'layouts/auth');
    }

    public function sendResetLink(Request $request): void
    {
        $validator = new Validator();
        $clean = $validator->validate($request->all(), ['email' => 'required|email']);
        if ($validator->fails()) {
            $this->flash('error', $validator->firstError());
            $this->redirect('/forgot-password');
        }

        $auth = new AuthService();
        $tokenData = $auth->createPasswordResetToken($this->salonId(), $clean['email']);

        if ($tokenData && (is_demo_mode() || env('MAIL_DRIVER', 'log') === 'log')) {
            $resetUrl = base_url('reset-password?token=' . $tokenData['raw_token']);
            @file_put_contents(
                BASE_PATH . '/storage/logs/mail.log',
                sprintf("[%s] Password reset for %s: %s\n", date('Y-m-d H:i:s'), $clean['email'], $resetUrl),
                FILE_APPEND | LOCK_EX
            );
            if (is_demo_mode()) {
                $this->flash('info', 'Demo/Log Mailer: Reset link generated — ' . $resetUrl);
                $this->redirect('/forgot-password');
            }
        }

        $this->flash('success', 'If an account matches that email, password reset instructions have been sent.');
        $this->redirect('/forgot-password');
    }

    public function showResetPassword(Request $request): void
    {
        $token = (string) $request->query('token', '');
        $this->view('auth/reset-password', [
            'title' => 'Set New Password',
            'token' => $token,
        ], 'layouts/auth');
    }

    public function resetPassword(Request $request): void
    {
        $validator = new Validator();
        $clean = $validator->validate($request->all(), [
            'token'    => 'required',
            'password' => 'required|min:8|max:100',
        ]);

        if ($validator->fails()) {
            $this->flash('error', $validator->firstError());
            $this->redirect('/reset-password?token=' . urlencode((string) $request->input('token', '')));
        }

        if ($request->input('password') !== $request->input('password_confirmation')) {
            $this->flash('error', 'Password confirmation does not match.');
            $this->redirect('/reset-password?token=' . urlencode((string) $clean['token']));
        }

        $auth = new AuthService();
        $res = $auth->resetPasswordWithToken($clean['token'], $clean['password']);
        if (!$res['ok']) {
            $this->flash('error', $res['message']);
            $this->redirect('/forgot-password');
        }

        $this->flash('success', 'Your password has been updated. Please sign in.');
        $this->redirect('/login');
    }
}
