<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private readonly JwtService $jwt) {}

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'sometimes|in:user,creator',
        ], [
            'name.required' => 'Nama harus diisi',
            'email.required' => 'Email harus diisi',
            'email.unique' => 'Email sudah terdaftar',
            'password.min' => 'Password minimal 8 karakter',
            'role.in' => 'Role hanya boleh user atau creator',
        ]);

        $user = User::create([
            ...$data,
            'role' => $data['role'] ?? 'user',
        ]);

        return response()->json([
            'message' => 'Registrasi berhasil',
            'access_token' => $this->jwt->issue($user),
            'token_type' => 'Bearer',
            'expires_in' => JwtService::TTL_SECONDS,
            'user' => new UserResource($user),
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau password salah'], 401);
        }

        return response()->json([
            'message' => 'Login berhasil',
            'access_token' => $this->jwt->issue($user),
            'token_type' => 'Bearer',
            'expires_in' => JwtService::TTL_SECONDS,
            'user' => new UserResource($user),
        ]);
    }

    public function me(Request $request)
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request)
    {
        if ($token = $request->bearerToken()) {
            $this->jwt->revoke($token);
        }

        return response()->json(['message' => 'Logout berhasil']);
    }
}
