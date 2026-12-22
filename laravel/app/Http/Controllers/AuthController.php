<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends AuthBaseController
{
    public function create(): View
    {
        return view('auth.signin');
    }

    public function registration(Request $request): RedirectResponse
    {
        $this->registerReader($request);

        return redirect()->route('login')
            ->with('status', 'Регистрация завершена. Войдите в аккаунт.');
    }

    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $this->credentials($request);

        if (strlen($credentials['password']) > 72
            || str_contains($credentials['password'], "\0")
            || ! Auth::guard('web')->attempt($credentials)) {
            return back()->withErrors(['email' => 'Неверный email или пароль.'])
                ->withInput($request->only('email'));
        }

        $request->session()->regenerate();

        $token = Auth::guard('web')->user()->createToken('web-session', ['*'], now()->addDay());
        $request->session()->put('auth_token_id', $token->accessToken->getKey());

        return redirect()->route('home')->with('status', 'Вы вошли в аккаунт.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        $tokenId = $request->session()->get('auth_token_id');
        if ($tokenId !== null) {
            $user->tokens()->whereKey($tokenId)->delete();
        }
        if ($user->currentAccessToken() instanceof PersonalAccessToken) {
            $user->currentAccessToken()->delete();
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Вы вышли из аккаунта.');
    }
}
