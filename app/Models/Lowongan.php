<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Lowongan extends Model
{
    use HasFactory;

    protected $table = 'lowongan';

    protected $fillable = [
        'penyedia_id',
        'nama_perusahaan',
        'kategori_id',
        'judul_posisi',
        'jenis_pekerjaan',
        'tipe_lokasi',
        'lokasi_kota',
        'waktu_kerja',
        'deskripsi',
        'persyaratan',
        'kompensasi',
        'status_aktif',
        'tanggal_mulai_pendaftaran',
        'tanggal_deadline',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'tanggal_mulai_pendaftaran' => 'date',
            'tanggal_deadline' => 'date',
        ];
    }

    /**
     * Memformat kolom tanggal milik lowongan ke format Bahasa Indonesia.
     */
    public function formatTanggal(string $kolom, string $format = 'd M Y', string $fallback = '-'): string
    {
        $nilai = $this->getAttribute($kolom);
        if (!$nilai) {
            return $fallback;
        }

        return Carbon::parse($nilai)->locale('id')->translatedFormat($format);
    }

    /**
     * Mengambil nama perusahaan yang ditampilkan (nama PT khusus lowongan atau default profil penyedia).
     */
    public function namaPerusahaanTampil(): string
    {
        $namaKhusus = trim((string) $this->nama_perusahaan);
        if ($namaKhusus !== '') {
            return $namaKhusus;
        }

        return $this->penyedia?->nama_organisasi ?? 'Mitra KerjaKita';
    }

    /**
     * Cek apakah tanggal akhir pendaftaran lowongan sudah melewati hari ini.
     */
    public function isKedaluwarsa(): bool
    {
        return $this->tanggal_deadline !== null
            && $this->tanggal_deadline->toDateString() < now()->toDateString();
    }

    /**
     * Cek apakah lowongan aktif dan belum melewati tanggal deadline.
     */
    public function isAktif(): bool
    {
        return (bool) $this->status_aktif && !$this->isKedaluwarsa();
    }

    /**
     * Cek apakah lowongan aktif tetapi tanggal mulai pendaftarannya masih di masa depan.
     */
    public function isBelumDibuka(): bool
    {
        return $this->isAktif()
            && $this->tanggal_mulai_pendaftaran !== null
            && $this->tanggal_mulai_pendaftaran->toDateString() > now()->toDateString();
    }

    /**
     * Cek apakah lowongan aktif dan pendaftaran sudah dibuka.
     */
    public function isSedangDibuka(): bool
    {
        return $this->isAktif() && !$this->isBelumDibuka();
    }

    /**
     * Mengembalikan status pendaftaran lowongan: 'dibuka', 'belum_dibuka', atau 'ditutup'.
     */
    public function statusPendaftaran(): string
    {
        if (!$this->isAktif()) {
            return 'ditutup';
        }

        return $this->isBelumDibuka() ? 'belum_dibuka' : 'dibuka';
    }

    /**
     * Tutup lowongan (F-12).
     */
    public function tutup(): bool
    {
        $this->status_aktif = false;
        return $this->save();
    }

    /**
     * Menutup otomatis seluruh lowongan aktif yang sudah melewati tanggal deadline.
     */
    public static function tutupKedaluwarsa(?int $penyediaId = null): int
    {
        return static::query()
            ->when($penyediaId !== null, fn (Builder $q) => $q->where('penyedia_id', $penyediaId))
            ->where('status_aktif', true)
            ->whereNotNull('tanggal_deadline')
            ->whereDate('tanggal_deadline', '<', now()->toDateString())
            ->update(['status_aktif' => false]);
    }

    /**
     * Scope untuk menghitung jumlah pelamar aktif (mengecualikan lamaran Dibatalkan).
     */
    public function scopeWithJumlahPelamar(Builder $query): Builder
    {
        return $query->withCount([
            'lamaran as jumlah_pelamar' => fn (Builder $q) => $q->where('status_lamaran', '!=', Lamaran::STATUS_DIBATALKAN),
        ]);
    }

    /**
     * Scope untuk mengambil lowongan aktif yang belum melewati deadline.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true)
            ->where(function (Builder $q) {
                $q->whereNull('tanggal_deadline')
                    ->orWhereDate('tanggal_deadline', '>=', now()->toDateString());
            });
    }

    /**
     * Scope pencarian kata kunci pada judul posisi atau nama perusahaan (F-14 / FR-09).
     */
    public function scopeCari(Builder $query, ?string $keyword): Builder
    {
        if (empty($keyword)) {
            return $query;
        }

        $term = '%' . trim($keyword) . '%';

        return $query->where(function (Builder $q) use ($term) {
            $q->where('judul_posisi', 'LIKE', $term)
              ->orWhere('nama_perusahaan', 'LIKE', $term)
              ->orWhereHas('penyedia', function (Builder $p) use ($term) {
                  $p->where('nama_organisasi', 'LIKE', $term);
              });
        });
    }

    /**
     * Scope filter multi-kriteria: kategori, jenis pekerjaan, tipe lokasi, lokasi kota (F-14 / FR-10).
     */
    public function scopeFilter(Builder $query, array $params = []): Builder
    {
        if (!empty($params['kategori_id'])) {
            $query->where('kategori_id', $params['kategori_id']);
        }

        if (!empty($params['kategori_slug']) && $params['kategori_slug'] !== 'semua') {
            $query->whereHas('kategori', function (Builder $q) use ($params) {
                $q->where('slug', $params['kategori_slug']);
            });
        }

        if (!empty($params['jenis_pekerjaan']) && $params['jenis_pekerjaan'] !== 'semua') {
            $query->where('jenis_pekerjaan', $params['jenis_pekerjaan']);
        }

        if (!empty($params['tipe_lokasi']) && $params['tipe_lokasi'] !== 'semua') {
            $query->where('tipe_lokasi', $params['tipe_lokasi']);
        }

        if (!empty($params['lokasi_kota'])) {
            $query->where('lokasi_kota', 'LIKE', '%' . trim($params['lokasi_kota']) . '%');
        }

        if (!empty($params['waktu_kerja'])) {
            $query->where('waktu_kerja', 'LIKE', '%' . trim($params['waktu_kerja']) . '%');
        }

        return $query;
    }

    /**
     * Cek apakah lowongan sudah disimpan oleh mahasiswa tertentu.
     */
    public function sudahDisimpan(int $mahasiswaId): bool
    {
        return $this->lowonganTersimpan()->where('mahasiswa_id', $mahasiswaId)->exists();
    }

    /**
     * Cek apakah lowongan memiliki lamaran aktif (bukan Dibatalkan) dari mahasiswa tertentu (F-16 / PBI-25).
     */
    public function sudahDilamar(int $mahasiswaId): bool
    {
        return $this->lamaran()
            ->where('mahasiswa_id', $mahasiswaId)
            ->where('status_lamaran', '!=', Lamaran::STATUS_DIBATALKAN)
            ->exists();
    }

    /**
     * Relasi ke profil penyedia (N:1)
     */
    public function penyedia(): BelongsTo
    {
        return $this->belongsTo(PenyediaProfile::class, 'penyedia_id');
    }

    /**
     * Relasi ke kategori lowongan (N:1)
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriLowongan::class, 'kategori_id');
    }

    /**
     * Relasi ke lowongan tersimpan (1:N)
     */
    public function lowonganTersimpan(): HasMany
    {
        return $this->hasMany(LowonganTersimpan::class, 'lowongan_id');
    }

    /**
     * Relasi ke lamaran (1:N)
     */
    public function lamaran(): HasMany
    {
        return $this->hasMany(Lamaran::class, 'lowongan_id');
    }
}
