<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class FrontofficeAuthController extends Controller
{
    public function session(Request $request): JsonResponse
    {
        $userId = $request->session()->get('passgo_frontoffice_user_id');
        $user = $userId
            ? DB::table('pengguna')->where('id_pengguna', $userId)->where('peran', 'pengguna')->first()
            : null;

        if (!$user) {
            $request->session()->forget('passgo_frontoffice_user_id');
        }

        return response()->json([
            'success' => true,
            'csrf_token' => csrf_token(),
            'user' => $user ? $this->publicUser($user) : null,
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $request->merge([
            'username' => mb_strtolower(trim((string) $request->input('username'))),
            'nama_pengguna' => trim((string) $request->input('nama_pengguna')),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'no_telepon' => trim((string) $request->input('no_telepon')),
        ]);

        $validated = $request->validate([
            'username' => 'required|string|min:3|max:80|alpha_dash:ascii|unique:pengguna,username',
            'nama_pengguna' => 'required|string|max:150',
            'password' => 'required|string|min:8|max:255|confirmed',
            'email' => 'required|email|max:190|unique:pengguna,email',
            'no_telepon' => 'required|string|max:30',
        ]);

        $userId = DB::table('pengguna')->insertGetId([
            'username' => $validated['username'],
            'nama_pengguna' => $validated['nama_pengguna'],
            'kata_sandi' => Hash::make($validated['password']),
            'peran' => 'pengguna',
            'email' => $validated['email'],
            'no_telepon' => $validated['no_telepon'],
        ], 'id_pengguna');

        $request->session()->regenerate();
        $request->session()->put('passgo_frontoffice_user_id', $userId);
        $user = DB::table('pengguna')->where('id_pengguna', $userId)->first();

        return response()->json([
            'success' => true,
            'message' => 'Akun PassGo berhasil dibuat.',
            'user' => $this->publicUser($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->merge([
            'username' => mb_strtolower(trim((string) $request->input('username'))),
        ]);

        $validated = $request->validate([
            'username' => 'required|string|max:80',
            'password' => 'required|string|max:255',
        ]);

        $user = DB::table('pengguna')
            ->where('username', $validated['username'])
            ->where('peran', 'pengguna')
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->kata_sandi)) {
            return response()->json([
                'success' => false,
                'message' => 'Username atau kata sandi tidak sesuai.',
            ], 422);
        }

        $request->session()->regenerate();
        $request->session()->put('passgo_frontoffice_user_id', $user->id_pengguna);

        return response()->json([
            'success' => true,
            'message' => 'Berhasil masuk ke akun PassGo.',
            'user' => $this->publicUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->session()->forget('passgo_frontoffice_user_id');
        $request->session()->regenerateToken();

        return response()->json(['success' => true, 'message' => 'Kamu sudah keluar dari akun PassGo.']);
    }

    private function publicUser(object $user): array
    {
        return [
            'id' => (string) $user->id_pengguna,
            'username' => $user->username,
            'name' => $user->nama_pengguna,
            'email' => $user->email,
            'phone' => $user->no_telepon,
        ];
    }
}
