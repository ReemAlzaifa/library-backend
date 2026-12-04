<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WebAuthService
{
    // تسجيل دخول صاحب المكتبة فقط (Session)
    public function attemptOwnerLogin(Request $request, string $phone, string $password): bool
    {
        $guard = Auth::guard('web');

        if (! $guard->attempt(['phone' => $phone, 'password' => $password])) {
            return false;
        }

        if ($guard->user()->role !== 'owner') {
            $guard->logout();
            $this->resetSession($request);

            return false;
        }

        $request->session()->regenerate();

        return true;
    }

    public function logout(Request $request): void
    {
        Auth::guard('web')->logout();
        $this->resetSession($request);
    }

    // يمسح الـ session بس بيحافظ على لغة اللوحة
    private function resetSession(Request $request): void
    {
        $locale = $request->session()->get('web_locale');

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($locale !== null) {
            $request->session()->put('web_locale', $locale);
        }
    }
}