<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\AuthBaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends AuthBaseController
{
    public function create(): JsonResponse
    {
        return response()->json(['fields' => ['name', 'email', 'password']]);
    }

    public function registration(Request $request): JsonResponse
    {
        $user = $this->registerReader($request);

        return response()->json([
            'message' => 'Регистрация завершена. Войдите в аккаунт.',
            'user' => $user,
        ], 201);
    }

    public function loginForm(): JsonResponse
    {
        return response()->json(['fields' => ['email', 'password']]);
    }

    public function authenticate(Request $request): JsonResponse
    {
        $credentials = $this->credentials($request);
        $guard = Auth::guard('web');
        if (strlen($credentials['password']) > 72
            || str_contains($credentials['password'], "\0")
            || ! $guard->once($credentials)) {
            return response()->json(['message' => 'Неверный email или пароль.'], 401);
        }

        $user = $guard->user();
        $token = $user->createToken('api', ['*'], now()->addDay());

        return response()->json([
            'message' => 'Вы вошли в аккаунт.',
            'user' => $user,
            'token_type' => 'Bearer',
            'token' => $token->plainTextToken,
        ]);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken, 401);
        $token->delete();

        return response()->json(['message' => 'Вы вышли из аккаунта.']);
    }
}
