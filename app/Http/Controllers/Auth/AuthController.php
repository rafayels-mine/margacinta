<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\AktivitasLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin(Request $request): JsonResponse|RedirectResponse|View
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => 'Silakan masuk.'], 401);
        }

        return $request->user() ? redirect()->route('dashboard') : view('auth.login');
    }

    public function login(LoginRequest $request, AktivitasLogger $logger): JsonResponse|RedirectResponse
    {
        if (! Auth::attempt($request->only('email', 'password'))) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        $request->session()->regenerate();
        $logger->catat('login', $request->user());

        if (! $request->expectsJson()) {
            return redirect()->intended(route('dashboard'))->with('success', 'Selamat datang, '.$request->user()->name.'.');
        }

        return $this->ok($this->profil($request), 200, 'Berhasil masuk.');
    }

    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (! $request->expectsJson()) {
            return redirect()->route('login')->with('success', 'Anda telah keluar.');
        }

        return $this->ok(null, 200, 'Berhasil keluar.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->ok($this->profil($request));
    }

    private function profil(Request $request): array
    {
        $u = $request->user();

        return [
            'id_user' => $u->id_user,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role->value,
            'role_label' => $u->role->label(),
        ];
    }
}
