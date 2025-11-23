<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use JsonException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $user = User::create([
               'name' => $request->validated('name'),
               'email' => $request->validated('email'),
               'password' => Hash::make($request->validated('password')),
            ]);

            $token = $user->createToken('auth-token')->plainTextToken;

            return response()->json([
                'message' => 'Успешная регистрация',
                'data' => [
                    'user' => UserResource::make($user),
                    'access_token' =>$token,
                ],
            ], 201);
        } catch (Exception $e) {
            Log::error("Не удалось зарегистрировать пользователя с почтой: {$request->validated('email')}. Ошибка: {$e->getMessage()}");
            return response()->json([
                'message' => 'Ошибка при регистрации',
                'error' => app()->environment() === 'production' ? 'Internal server error' : $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @throws JsonException
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (!$user || !Hash::check($request->validated('password'), $user->password)) {
            return response()->json([
                'message' => 'Не правильный логин или пароль',
            ], 422);
        }

        $user->tokens()->delete();
        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Успешная авторизация',
            'data' => [
                'user' => UserResource::make($user),
                'access_token' => $token,
            ],
        ], 200);
    }


    public function logout(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Успешный выход',
        ], 200);
    }
}
