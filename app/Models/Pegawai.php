<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Pegawai extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = [
        'nama',
        'email',
        'password',
        'jabatan'
    ];

    protected $hidden = [
        'password',
    ];

    // 🔗 RELASI
    public function absensis()
    {
        return $this->hasMany(Absensi::class);
    }

    public function embeddings()
    {
        return $this->hasMany(FaceEmbedding::class);
    }
}