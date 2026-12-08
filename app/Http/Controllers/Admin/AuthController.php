<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Models\AdminUser;
use App\Services\AuditLogService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function showLoginForm(): View
    {
        return view('admin.auth.login');
    }

    public function showForgotPasswordForm(): View
    {
        return view('admin.auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email:rfc', 'max:190'],
        ]);

        Password::broker('admin_users')->sendResetLink($credentials);

        // Respons generik mencegah penebakan alamat email akun admin.
        return back()->with('status', 'Jika email tersebut terdaftar, tautan penggantian password akan dikirim.');
    }

    public function showResetPasswordForm(Request $request, string $token): View
    {
        return view('admin.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'password' => ['required', 'string', PasswordRule::min(10)->mixedCase()->numbers()->symbols(), 'confirmed'],
        ]);

        $status = Password::broker('admin_users')->reset(
            $credentials,
            function (AdminUser $admin, string $password): void {
                $admin->forceFill([
                    'password_hash' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))
                        ->where('user_id', $admin->id)
                        ->delete();
                }

                event(new PasswordReset($admin));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('admin.login')->with('success', 'Password berhasil diperbarui. Silakan masuk kembali.');
        }

        return back()->withInput($request->only('email'))->withErrors([
            'email' => 'Tautan penggantian password tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.',
        ]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = [
            'username' => $request->validated('username'),
            'password' => $request->validated('password'),
        ];

        if (! Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $this->audit->record(
                action: 'login_failed',
                entityType: 'admin_users',
                entityId: null,
                summary: "Percobaan login gagal untuk username: {$credentials['username']}",
            );

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau password salah.']);
        }

        /** @var AdminUser $admin */
        $admin = Auth::guard('admin')->user();

        if (! $admin->is_active) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $this->audit->record(
                action: 'login_blocked_inactive',
                entityType: 'admin_users',
                entityId: $admin->id,
                summary: "Percobaan login akun nonaktif ditolak: {$admin->username}",
                actor: $admin,
            );

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Kredensial tidak valid atau akun sedang dinonaktifkan.']);
        }

        $request->session()->regenerate();
        $admin->update(['last_login_at' => now()]);

        $this->audit->record(
            action: 'login_success',
            entityType: 'admin_users',
            entityId: $admin->id,
            summary: "Login berhasil: {$admin->name}",
            actor: $admin,
        );

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        /** @var AdminUser|null $admin */
        $admin = Auth::guard('admin')->user();

        if ($admin) {
            $this->audit->record(
                action: 'logout',
                entityType: 'admin_users',
                entityId: $admin->id,
                summary: "Logout: {$admin->name}",
                actor: $admin,
            );
        }

        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
