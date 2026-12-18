<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.signin');
    }

    public function registration(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['bail', 'required', 'string', 'min:8', 'max:72',
                function (string $attribute, string $value, \Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Пароль должен содержать не более 72 байт и не содержать нулевой символ.');
                    }
                },
            ],
        ], [
            'name.required' => 'Введите имя.',
            'email.required' => 'Введите электронную почту.',
            'email.email' => 'Введите корректный адрес электронной почты.',
            'email.unique' => 'Пользователь с таким адресом уже зарегистрирован.',
            'password.required' => 'Введите пароль.',
            'password.min' => 'Пароль должен содержать не менее 8 символов.',
            'password.max' => 'Пароль должен содержать не более 72 символов.',
            'string' => 'Введите текстовое значение.',
            'max' => 'Поле должно содержать не более :max символов.',
        ]);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $user->role()->associate(Role::firstOrCreate(['slug' => Role::READER], ['name' => 'Читатель']));
        $user->save();

        return redirect()->route('login')
            ->with('status', 'Регистрация завершена. Войдите в аккаунт.');
    }

    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
        ], [
            'email.required' => 'Введите электронную почту.',
            'email.email' => 'Введите корректный адрес электронной почты.',
            'password.required' => 'Введите пароль.',
            'string' => 'Введите текстовое значение.',
            'max' => 'Поле должно содержать не более :max символов.',
        ]);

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

    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }
    }
}
