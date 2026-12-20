<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class PenyediaProfile extends Model
{
    public const DEFAULT_LOGO_ASSET = 'images/kerjakita-icon.png';

    public const STATUS_UNVERIFIED = 'unverified';
    public const STATUS_PENDING    = 'pending';
    public const STATUS_VERIFIED   = 'verified';
    public const STATUS_REJECTED   = 'rejected';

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

    protected $appends = [
        'logo_url',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    /**
     * URL logo aktual jika file benar-benar tersedia pada disk public; null jika belum ada / hilang.
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (empty($this->logo_path)) {
            return null;
        }

        if (!Storage::disk('public')->exists($this->logo_path)) {
            return null;
        }

        return asset('storage/' . $this->logo_path);
    }

    /**
     * URL logo yang selalu aman ditampilkan (logo aktual atau logo default KerjaKita).
     */
    public function displayLogoUrl(): string
    {
        return $this->logo_url ?? asset(self::DEFAULT_LOGO_ASSET);
    }

    /**
     * Ringkasan status verifikasi organisasi berdasarkan data aktual di database.
     * Tidak pernah mengubah atau memalsukan status secara otomatis.
     *
     * @return array{status: string, label: string, description: string, is_verified: bool, catatan: ?string, verified_at: ?string}
     */
    public function verificationMeta(): array
    {
        $rawStatus = $this->status_verifikasi;
        $status = filled($rawStatus) ? $rawStatus : self::STATUS_UNVERIFIED;

        [$label, $description] = match ($status) {
            self::STATUS_VERIFIED => [
                'Terverifikasi',
                $this->verified_at
                    ? 'Profil organisasi Anda telah diverifikasi pada ' . $this->verified_at->format('d M Y') . '.'
                    : 'Profil organisasi Anda telah diverifikasi sebagai mitra resmi KerjaKita.',
            ],
            self::STATUS_PENDING => [
                'Menunggu Verifikasi',
                'Data profil organisasi Anda tercatat dan sedang menunggu proses verifikasi.',
            ],
            self::STATUS_REJECTED => [
                'Perlu Perbaikan Verifikasi',
                'Verifikasi organisasi memerlukan pembaruan data sesuai catatan di bawah ini.',
            ],
            default => [
                'Belum Diverifikasi',
                'Profil organisasi Anda belum melalui proses verifikasi. Lengkapi data profil terlebih dahulu.',
            ],
        };

        return [
            'status'      => $status,
            'label'       => $label,
            'description' => $description,
            'is_verified' => $status === self::STATUS_VERIFIED,
            'catatan'     => $this->catatan_verifikasi,
            'verified_at' => $this->verified_at?->toIso8601String(),
        ];
    }

    /**
     * Perhitungan kelengkapan profil organisasi berdasarkan 8 kolom aktual di database.
     *
     * @return array{filled: int, total: int, percentage: int, missing: array<int, string>, is_empty: bool}
     */
    public function completenessSummary(): array
    {
        $items = [
            'Nama Organisasi' => filled($this->nama_organisasi),
            'Bidang Usaha'    => filled($this->bidang_usaha),
            'Kontak'          => filled($this->kontak),
            'Website'         => filled($this->website),
            'Kota'            => filled($this->kota),
            'Alamat Lengkap'  => filled($this->alamat),
            'Deskripsi'       => filled($this->deskripsi),
            'Logo Organisasi' => $this->logo_url !== null,
        ];

        $total = count($items);
        $filled = count(array_filter($items));
        $missing = array_keys(array_filter($items, fn (bool $v) => !$v));
        $optionalFilled = $filled - ($items['Nama Organisasi'] ? 1 : 0);

        return [
            'filled'     => $filled,
            'total'      => $total,
            'percentage' => (int) round(($filled / $total) * 100),
            'missing'    => $missing,
            'is_empty'   => $optionalFilled === 0,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lowongan(): HasMany
    {
        return $this->hasMany(Lowongan::class, 'penyedia_id');
    }
}
