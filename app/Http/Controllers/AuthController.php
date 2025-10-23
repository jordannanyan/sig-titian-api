<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    public function login(Request $r)
    {
        $r->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'nullable|string'
        ]);

        $user = User::where('email', $r->email)->first();
        if (!$user || !Hash::check($r->password, $user->password_hash) || !$user->is_active) {
            return response()->json(['message' => 'Kredensial salah'], 422);
        }

        $token = $user->createToken($r->device_name ?: 'web')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $user->load('roles:id,name')
        ]);
    }

    public function me(Request $r)
    {
        return $r->user()->load('roles:id,name');
    }

    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()->delete();
        return response()->json(['ok'=>true]);
    }
}
