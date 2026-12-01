<?php

namespace App\Http\Controllers\Api;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends ApiController
{
    public function register(Request $request): JsonResponse
    {
        $data = $this->jsonBody($request);

        if (
            $data === null ||
            ! isset($data['name'], $data['email'], $data['password']) ||
            ! is_string($data['name']) ||
            ! is_string($data['email']) ||
            ! is_string($data['password']) ||
            trim($data['name']) === '' ||
            trim($data['email']) === '' ||
            $data['password'] === ''
        ) {
            return response()->json(['error' => 'Name, email, and password are required'], 400);
        }

        $name = trim($data['name']);
        $email = trim($data['email']);

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['error' => 'Invalid email address'], 400);
        }

        if (User::where('email', $email)->exists()) {
            return response()->json(['error' => 'Email is already registered'], 409);
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password_hash' => Hash::make($data['password']),
        ]);

        return response()->json([
            'message' => 'Student registered successfully',
            'user_id' => (int) $user->id,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $this->jsonBody($request);

        if (
            $data === null ||
            ! isset($data['email'], $data['password']) ||
            ! is_string($data['email']) ||
            ! is_string($data['password']) ||
            trim($data['email']) === '' ||
            $data['password'] === ''
        ) {
            return response()->json(['error' => 'Email and password are required'], 400);
        }

        $user = User::where('email', trim($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password_hash)) {
            return response()->json(['error' => 'Invalid email or password'], 401);
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = now()->addDay();

        ApiToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt,
        ]);

        return response()->json([
            'message' => 'Login successful',
            'token_type' => 'Bearer',
            'token' => $token,
            'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->attributes->get('api_token')->delete();

        return response()->json(null, 204);
    }
}
