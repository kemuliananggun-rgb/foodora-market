<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();
        $intent = $request->input('login_intent');
        $intent = is_string($intent) && $intent !== '' ? $intent : null;

        $role = $this->resolveRole($user);

        // Kartu yang dipilih hanya petunjuk. Untuk akun admin, kartu diabaikan.
        if ($intent !== null && $role !== 'admin' && $intent !== $role) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai untuk tujuan masuk ini.',
            ]);
        }

        return redirect()->to($this->redirectPathForRole($role));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Determine the effective role for redirect/intent checks.
     */
    private function resolveRole($user): string
    {
        if ($user?->hasRole('admin')) {
            return 'admin';
        }

        if ($user?->hasRole('vendor')) {
            return 'vendor';
        }

        if ($user?->hasRole('customer')) {
            return 'customer';
        }

        return 'customer';
    }

    /**
     * Resolve the post-login destination by role.
     */
    private function redirectPathForRole(string $role): string
    {
        if ($role === 'admin') {
            return route('dashboard', absolute: false);
        }

        if ($role === 'vendor') {
            if (Route::has('vendor.dashboard')) {
                return route('vendor.dashboard', absolute: false);
            }

            return route('vendor.products.index', absolute: false);
        }

        return route('home', absolute: false);
    }
}
