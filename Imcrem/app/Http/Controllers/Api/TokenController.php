<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\Auth\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class TokenController extends Controller
{
    public function store(LoginRequest $request, AuthService $authService): JsonResponse
    {
        $usuario = $authService->authenticate(
            $request->string('username')->toString(),
            $request->string('password')->toString(),
        );

        if ($usuario === null) {
            return response()->json(['message' => 'Las credenciales no son válidas.'], 422);
        }

        $token = $usuario->createToken(
            'imcrem-api',
            ['*'],
            now()->addMinutes($authService->tokenExpirationMinutes()),
        );
        $usuario->load('empresa');

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'expires_in' => $authService->tokenExpirationMinutes() * 60,
            'user' => new UserResource($usuario),
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->fresh(['empresa']));
    }

    public function destroy(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if (! $token instanceof PersonalAccessToken && $request->bearerToken()) {
            $token = PersonalAccessToken::findToken($request->bearerToken());
        }

        if ($token !== null) {
            $token->delete();
        }

        return response()->json(['message' => 'Sesión API cerrada correctamente.']);
    }
}
