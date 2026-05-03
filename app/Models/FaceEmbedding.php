<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaceEmbedding extends Model
{
    protected $fillable = [
        'pegawai_id',
        'embedding'
    ];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class);
    }
}