<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Masyarakat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
        public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:masyarakat,email|unique:admin,email',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $masyarakat = Masyarakat::create([
            'nama_lengkap' => $validated['nama_lengkap'],
            'email' => $validated['email'],
            'password_hash' => Hash::make($validated['password']),
            'status' => 'aktif',
        ]);
        $token = $masyarakat->createToken('api-token', ['role:masyarakat'])->plainTextToken;
        return response()->json([
            'status' => 'success',
            'message' => 'Registrasi berhasil.',
            'token_type' => 'Bearer',
            'access_token' => $token,
            'role' => 'masyarakat',
            'user' => $masyarakat,
        ], 201);
    }
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);
        $admin = Admin::where('email', $validated['email'])->first();
        if ($admin && Hash::check($validated['password'], $admin->password_hash)) {
            if ($admin->status !== 'aktif') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akun admin sedang tidak aktif.',
                ], 403);
            }
            $token = $admin->createToken('api-token', ['role:admin'])->plainTextToken;
            return response()->json([
                'status' => 'success',
                'message' => 'Login admin berhasil.',
                'token_type' => 'Bearer',
                'access_token' => $token,
                'role' => 'admin',
                'user' => $admin,
            ], 200);
        }
        $masyarakat = Masyarakat::where('email', $validated['email'])->first();
        if ($masyarakat && Hash::check($validated['password'], $masyarakat->password_hash)) {
            if ($masyarakat->status !== 'aktif') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akun Anda telah dinonaktifkan.',
                ], 403);
            }
            $token = $masyarakat->createToken('api-token', ['role:masyarakat'])->plainTextToken;
            return response()->json([
                'status' => 'success',
                'message' => 'Login berhasil.',
                'token_type' => 'Bearer',
                'access_token' => $token,
                'role' => 'masyarakat',
                'user' => $masyarakat,
            ], 200);
        }
        return response()->json([
            'status' => 'error',
            'message' => 'Email atau password salah.',
        ], 401);
    }
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json([
            'status' => 'success',
            'message' => 'Logout berhasil, token telah dicabut.',
        ], 200);
    }
}
