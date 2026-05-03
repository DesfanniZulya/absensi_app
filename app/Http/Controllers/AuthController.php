<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pegawai;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'password' => 'required'
        ]);

        $pegawai = Pegawai::where('email', $request->email)->first();

        if (!$pegawai || !Hash::check($request->password, $pegawai->password)) {
            return response()->json([
                'message' => 'Login gagal'
            ], 401);
        }

        $token = $pegawai->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => $pegawai
        ]);
    }

        public function register(Request $request)
        {
            $request->validate([
                'nama' => 'required',
                'email' => 'required|email|unique:pegawais',
                'password' => 'required|min:6',
                'jabatan' => 'required'
            ]);

            $pegawai = Pegawai::create([
                'nama' => $request->nama,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'jabatan' => $request->jabatan
            ]);

            $token = $pegawai->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Register berhasil',
                'token' => $token,
                'user' => $pegawai
            ]);
        }
}