<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenyediaProfile extends Model
{
    protected $table = 'penyedia_profiles';

  
protected $fillable = [
    'user_id',
    'nama_organisasi',
    'bidang_usaha',
    'deskripsi',
    'alamat',
    'kota',
    'website',
    'kontak',
    'logo_path',
    'status_verifikasi',
    'catatan_verifikasi',
    'verified_at',
];

protected function casts(): array
{
    return [
        'verified_at' => 'datetime',
    ];
}

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lowongan()
    {
        return $this->hasMany(Lowongan::class, 'penyedia_id');
    }
}