<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\HealthcareEmailPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(
        private readonly HealthcareEmailPolicy $emailPolicy,
    ) {}

    public function showLogin(Request $request): View
    {
        $activeAdmin = null;
        if ($aid = $request->session()->get('admin_id')) {
            $activeAdmin = Admin::find($aid);
        }

        $googleConfigured = filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));

        $simulatorEnabled = app()->environment(['local', 'testing'])
            && (bool) config('pulih.allow_local_oauth_simulator', true);

        return view('admin.login', [
            'activeAdmin' => $activeAdmin,
            'googleConfigured' => $googleConfigured,
            'simulatorEnabled' => $simulatorEnabled,
        ]);
    }

    /**
     * FR-01 / US-01: Mengarahkan petugas ke layar Google OAuth 2.0 (Laravel Socialite).
     */
    public function redirectToGoogle(): RedirectResponse
    {
        if (! filled(config('services.google.client_id')) || ! filled(config('services.google.client_secret'))) {
            return redirect()
                ->route('admin.login')
                ->with('oauth_error_title', 'Kredensial Google OAuth Belum Diisi di .env')
                ->with('oauth_error_desc', 'Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET pada file .env dari Google Cloud Console untuk mengaktifkan Sign in with Google sungguhan, atau gunakan panel uji lokal di bawah.');
        }

        return Socialite::driver('google')
            ->redirectUrl(route('admin.auth.google.callback'))
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    /**
     * Callback Google OAuth 2.0 + Validasi Ketat Email Resmi Layanan Kesehatan (BR-01).
     */
    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')
                ->redirectUrl(route('admin.auth.google.callback'))
                ->user();
        } catch (Throwable $e) {
            return redirect()
                ->route('admin.login')
                ->with('oauth_error_title', 'Autentikasi Google Dibatalkan atau Gagal')
                ->with('oauth_error_desc', 'Proses masuk dengan Akun Google tidak selesai. Silakan coba kembali.');
        }

        return $this->completeAdminLogin(
            request: $request,
            email: (string) $googleUser->getEmail(),
            name: (string) ($googleUser->getName() ?: $googleUser->getEmail()),
            googleId: (string) $googleUser->getId(),
            avatar: $googleUser->getAvatar(),
        );
    }

    /**
     * Mode uji lokal OAuth (khusus APP_ENV=local saat GOOGLE_CLIENT_ID belum diisi),
     * tetap melewati HealthcareEmailPolicy yang identik dengan callback Google asli.
     */
    public function localSimulateGoogle(Request $request): RedirectResponse
    {
        abort_unless(
            app()->environment(['local', 'testing']) && config('pulih.allow_local_oauth_simulator', true),
            403
        );

        $validated = $request->validate([
            'email' => ['required', 'string', 'max:191'],
            'nama' => ['nullable', 'string', 'max:150'],
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $fallbackName = ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $email)[0] ?? 'Admin Faskes'));

        return $this->completeAdminLogin(
            request: $request,
            email: $email,
            name: trim((string) ($validated['nama'] ?: $fallbackName)),
            googleId: 'local-oauth2|'.hash('sha256', $email),
            avatar: null,
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('admin_id');

        return redirect()->route('admin.login');
    }

    private function completeAdminLogin(
        Request $request,
        string $email,
        string $name,
        string $googleId,
        ?string $avatar
    ): RedirectResponse {
        $check = $this->emailPolicy->validate($email);

        if (! $check['ok']) {
            return redirect()
                ->route('admin.login')
                ->with('oauth_error_title', $check['title'])
                ->with('oauth_error_desc', $check['message']);
        }

        $admin = Admin::where('email', $check['email'])
            ->orWhere('google_id', $googleId)
            ->first();

        if ($admin) {
            $admin->update([
                'google_id' => $googleId,
                'nama' => $admin->nama ?: $name,
                'email' => $check['email'],
                'avatar' => $avatar ?: $admin->avatar,
            ]);
        } else {
            $admin = Admin::create([
                'google_id' => $googleId,
                'nama' => $name,
                'email' => $check['email'],
                'avatar' => $avatar,
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('admin_id', $admin->id);

        return redirect()->route('admin.dashboard');
    }
}
