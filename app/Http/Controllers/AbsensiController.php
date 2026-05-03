<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Absensi;
use App\Models\FaceEmbedding;

class AbsensiController extends Controller
{
     // 🔹 HITUNG JARAK GPS (Meter)
    private function distance($lat1, $lon1, $lat2, $lon2)
    {
        $earth = 6371000;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon/2) * sin($dLon/2);

        return $earth * (2 * atan2(sqrt($a), sqrt(1-$a)));
    }

    // 🔹 COMPARE WAJAH (Euclidean Distance)
    private function compareFace($stored, $input)
    {
        $stored = json_decode($stored);

        $sum = 0;

        for ($i = 0; $i < count($stored); $i++) {
            $sum += pow($stored[$i] - $input[$i], 2);
        }

        return sqrt($sum);
    }

    // 🔹 REGISTER WAJAH
    public function registerFace(Request $request)
    {
        $request->validate([
            'embedding' => 'required|array'
        ]);

        $pegawai = auth()->user();

        FaceEmbedding::create([
            'pegawai_id' => $pegawai->id,
            'embedding' => json_encode($request->embedding)
        ]);

        return response()->json([
            'message' => 'Wajah berhasil disimpan'
        ]);
    }

    // 🔹 ABSEN MASUK
    public function absenMasuk(Request $request)
    {
        $request->validate([
            'embedding' => 'required|array',
            'latitude' => 'required',
            'longitude' => 'required'
        ]);

        $pegawai = auth()->user();

        // 🔸 Ambil semua embedding user
        $embeddings = FaceEmbedding::where('pegawai_id', $pegawai->id)->get();

        if ($embeddings->isEmpty()) {
            return response()->json([
                'message' => 'Wajah belum didaftarkan'
            ], 400);
        }

        // 🔸 Cari embedding paling mirip
        $best = 999;

        foreach ($embeddings as $emb) {
            $dist = $this->compareFace($emb->embedding, $request->embedding);

            if ($dist < $best) {
                $best = $dist;
            }
        }

        // 🔸 Validasi wajah
        if ($best > 0.6) {
            return response()->json([
                'message' => 'Wajah tidak cocok',
                'score' => $best
            ], 401);
        }

        // 🔸 Koordinat kantor (PUNYA KAMU)
        $kantorLat = -6.577218616333219;
        $kantorLong = 106.7824236954577;

        $jarak = $this->distance(
            $request->latitude,
            $request->longitude,
            $kantorLat,
            $kantorLong
        );

        // 🔸 Validasi radius (100 meter)
        if ($jarak > 100) {
            return response()->json([
                'message' => 'Di luar area kantor',
                'jarak_meter' => round($jarak)
            ], 403);
        }

        // 🔸 Cek sudah absen hari ini
        $cek = Absensi::where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', today())
            ->first();

        if ($cek) {
            return response()->json([
                'message' => 'Sudah absen hari ini'
            ], 400);
        }

        // 🔸 Simpan absensi
        Absensi::create([
            'pegawai_id' => $pegawai->id,
            'tanggal' => now(),
            'jam_masuk' => now(),
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'waktu_absen' => now(),
            'status' => 'hadir'
        ]);

        return response()->json([
            'message' => 'Absen berhasil ✅',
            'face_score' => $best,
            'jarak_meter' => round($jarak)
        ]);
    }
}