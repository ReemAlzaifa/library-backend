<?php

namespace App\Http\Controllers;

use App\Http\Requests\Web\LoginRequest;
use App\Services\WebAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

class WebAuthController extends Controller
{
    public function __construct(private readonly WebAuthService $auth)
    {
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (! $this->auth->attemptOwnerLogin($request, $data['phone'], $data['password'])) {
            return back()
                ->withInput($request->only('phone'))
                ->withErrors(['phone' => __('web.invalid_credentials')]);
        }

        return redirect()->intended(route('dashboard.report'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->auth->logout($request);

        return redirect()->route('login');
    }
}