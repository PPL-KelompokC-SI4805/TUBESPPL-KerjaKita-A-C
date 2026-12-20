<?php

namespace App\Services;

use App\Models\KategoriLowongan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\LowonganTersimpan;
use App\Models\MahasiswaProfile;
use App\Models\PenyediaProfile;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class LowonganService
{
    protected ProfilSinkronisasiService $sinkronisasiService;

    public function __construct(?ProfilSinkronisasiService $sinkronisasiService = null)
    {
        $this->sinkronisasiService = $sinkronisasiService ?? new ProfilSinkronisasiService();
    }

    /**
     * Mengambil atau membuat profil mahasiswa untuk user yang sedang aktif.
     */
    public function getMahasiswaProfile(User $user): MahasiswaProfile
    {
        return MahasiswaProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['nama_lengkap' => $user->name]
        );
    }

    /**
     * Mengambil seluruh kategori lowongan beserta jumlah lowongan aktif (F-13, F-14).
     */
    public function getCategories(): Collection
    {
        Lowongan::tutupKedaluwarsa();

        return KategoriLowongan::withCount([
            'lowongan' => fn($q) => $q->aktif(),
        ])->get();
    }

    /**
     * Mengambil daftar lowongan aktif terbaru untuk panel dashboard mahasiswa.
     */
    public function getLatestActiveLowongan(int $limit = 5): Collection
    {
        Lowongan::tutupKedaluwarsa();

        return Lowongan::query()
            ->with(['penyedia:id,nama_organisasi,kota', 'kategori:id,nama_kategori,slug'])
            ->aktif()
            ->latest()
            ->orderByDesc('id')
            ->take($limit)
            ->get()
            ->each(function (Lowongan $job) {
                $this->attachStatusPendaftaran($job);
                $job->setAttribute(
                    'detail_url',
                    route('mahasiswa.lowongan', ['lowongan_id' => $job->id])
                );
            });
    }

    /**
     * Menyisipkan status periode pendaftaran lowongan untuk UI pelamar.
     */
    private function attachStatusPendaftaran(Lowongan $job): void
    {
        $job->setAttribute('pendaftaran_belum_dibuka', $job->isBelumDibuka());
        $job->setAttribute('status_pendaftaran', $job->statusPendaftaran());
    }

    /**
     * Mengambil ringkasan jumlah pelamar dan status lowongan untuk dashboard penyedia.
     *
     * @return array<string, mixed>
     */
    public function getRingkasanPelamarPenyedia(PenyediaProfile $penyedia): array
    {
        Lowongan::tutupKedaluwarsa($penyedia->id);

        $lowonganList = $penyedia->lowongan()
            ->with('penyedia:id,nama_organisasi')
            ->withJumlahPelamar()
            ->latest()
            ->orderByDesc('id')
            ->get();

        $statusCounts = Lamaran::query()
            ->whereHas('lowongan', fn (Builder $q) => $q->where('penyedia_id', $penyedia->id))
            ->where('status_lamaran', '!=', Lamaran::STATUS_DIBATALKAN)
            ->selectRaw('status_lamaran, COUNT(*) as jumlah')
            ->groupBy('status_lamaran')
            ->pluck('jumlah', 'status_lamaran');

        $pelamarPerLowongan = $lowonganList->map(function (Lowongan $job) {
            return [
                'id'              => $job->id,
                'judul_posisi'    => $job->judul_posisi,
                'nama_perusahaan' => $job->namaPerusahaanTampil(),
                'status_aktif'    => (bool) $job->status_aktif,
                'jumlah_pelamar'  => (int) ($job->jumlah_pelamar ?? 0),
                'pelamar_url'     => route('penyedia.lowongan.pelamar', $job->id),
            ];
        })->values()->all();

        $totalPelamar = (int) $statusCounts->sum();

        return [
            'total_lowongan'       => $lowonganList->count(),
            'lowongan_aktif'       => $lowonganList->where('status_aktif', true)->count(),
            'lowongan_ditutup'     => $lowonganList->where('status_aktif', false)->count(),
            'total_pelamar'        => $totalPelamar,
            'pelamar_terkirim'     => (int) ($statusCounts->get(Lamaran::STATUS_TERKIRIM, 0)),
            'pelamar_ditinjau'     => (int) ($statusCounts->get(Lamaran::STATUS_DITINJAU, 0)),
            'pelamar_diterima'     => (int) ($statusCounts->get(Lamaran::STATUS_DITERIMA, 0)),
            'pelamar_per_lowongan' => $pelamarPerLowongan,
        ];
    }

    /**
     * Mengambil daftar lowongan aktif dengan fitur pencarian kata kunci,
     * filter kategori/jenis/lokasi, pagination, dan indikator simpanan mahasiswa (F-13, F-14).
     *
     * @param  \App\Models\MahasiswaProfile  $mahasiswa
     * @param  array  $params
     * @param  int  $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getLowonganList(MahasiswaProfile $mahasiswa, array $params = [], int $perPage = 10): LengthAwarePaginator
    {
        Lowongan::tutupKedaluwarsa();

        $keyword = $params['search'] ?? $params['keyword'] ?? null;

        $query = Lowongan::query()
            ->with(['penyedia', 'kategori'])
            ->aktif()
            ->cari($keyword)
            ->filter($params)
            ->latest();

        $paginator = $query->paginate($perPage);

        // Ambil peta id lowongan yang sudah disimpan oleh mahasiswa ini
        $savedMap = LowonganTersimpan::where('mahasiswa_id', $mahasiswa->id)
            ->get(['id', 'lowongan_id', 'catatan_pribadi'])
            ->keyBy('lowongan_id');

        // Tambahkan metadata status simpan ke setiap item
        $paginator->getCollection()->transform(function (Lowongan $job) use ($savedMap, $mahasiswa) {
            $isSaved = $savedMap->has($job->id);
            $savedRecord = $isSaved ? $savedMap->get($job->id) : null;

            $job->is_saved = $isSaved;
            $job->saved_id = $savedRecord?->id;
            $job->catatan_pribadi = $savedRecord?->catatan_pribadi;
            $job->sudah_dilamar = $job->sudahDilamar($mahasiswa->id);
            $job->kecocokan_profil = $this->sinkronisasiService->hitungKecocokan($mahasiswa, $job);
            $this->attachStatusPendaftaran($job);

            return $job;
        });

        return $paginator;
    }

    /**
     * Mengambil detail lengkap satu lowongan aktif (F-13 / FR-11).
     *
     * @param  int  $lowonganId
     * @param  \App\Models\MahasiswaProfile  $mahasiswa
     * @return \App\Models\Lowongan
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function getLowonganDetail(int $lowonganId, MahasiswaProfile $mahasiswa): Lowongan
    {
        Lowongan::tutupKedaluwarsa();

        $lowongan = Lowongan::with(['penyedia', 'kategori'])
            ->aktif()
            ->find($lowonganId);

        if (!$lowongan) {
            throw ValidationException::withMessages([
                'lowongan' => ['Lowongan tidak ditemukan atau sudah tidak aktif.'],
            ]);
        }

        $saved = LowonganTersimpan::where('mahasiswa_id', $mahasiswa->id)
            ->where('lowongan_id', $lowonganId)
            ->first();

        $lowongan->is_saved = (bool) $saved;
        $lowongan->saved_id = $saved?->id;
        $lowongan->catatan_pribadi = $saved?->catatan_pribadi;
        $lowongan->sudah_dilamar = $lowongan->sudahDilamar($mahasiswa->id);
        $lowongan->kecocokan_profil = $this->sinkronisasiService->hitungKecocokan($mahasiswa, $lowongan);
        $lowongan->kelengkapan_profil_wajib = $this->sinkronisasiService->evaluasiKelengkapanProfilWajib($mahasiswa);
        $this->attachStatusPendaftaran($lowongan);

        return $lowongan;
    }

    /**
     * Mengambil daftar lowongan yang disimpan oleh mahasiswa beserta status lamaran (F-15 / PBI-25).
     * Mendukung filter jenis_pekerjaan, kategori (kategori_id / kategori_slug), status_aktif, dan keyword.
     *
     * @param  \App\Models\MahasiswaProfile  $mahasiswa
     * @param  array  $params
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getSavedLowonganList(MahasiswaProfile $mahasiswa, array $params = []): Collection
    {
        Lowongan::tutupKedaluwarsa();

        $query = LowonganTersimpan::query()
            ->with(['lowongan' => fn($q) => $q->with(['penyedia', 'kategori'])])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->latest();

        $this->applySavedLowonganFilters($query, $params);

        $savedList = $query->get();

        // Ambil peta lamaran mahasiswa dalam satu query untuk mencegah N+1
        $lamaranMap = Lamaran::where('mahasiswa_id', $mahasiswa->id)
            ->get(['lowongan_id', 'status_lamaran'])
            ->keyBy('lowongan_id');

        $savedList->each(function (LowonganTersimpan $item) use ($lamaranMap, $mahasiswa) {
            $lamaran = $lamaranMap->get($item->lowongan_id);
            $sudahDilamar = $lamaran !== null && $lamaran->status_lamaran !== Lamaran::STATUS_DIBATALKAN;
            $isSedangDibuka = (bool) $item->lowongan?->isSedangDibuka();

            $item->setAttribute('sudah_dilamar', $sudahDilamar);
            $item->setAttribute('status_lamaran', $lamaran?->status_lamaran);
            $item->setAttribute('bisa_dilamar', $isSedangDibuka && !$sudahDilamar);

            if ($item->lowongan) {
                $this->attachStatusPendaftaran($item->lowongan);
                $item->lowongan->setAttribute('sudah_dilamar', $sudahDilamar);
                $item->lowongan->setAttribute(
                    'kecocokan_profil',
                    $this->sinkronisasiService->hitungKecocokan($mahasiswa, $item->lowongan)
                );
            }
        });

        return $savedList;
    }

    /**
     * Mengambil ringkasan jumlah arsip lowongan tersimpan mahasiswa (PBI-25).
     */
    public function getSavedLowonganSummary(MahasiswaProfile $mahasiswa): array
    {
        Lowongan::tutupKedaluwarsa();

        $items = LowonganTersimpan::query()
            ->with('lowongan:id,jenis_pekerjaan,status_aktif')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->get();

        return [
            'total'       => $items->count(),
            'aktif'       => $items->filter(fn($i) => (bool) $i->lowongan?->status_aktif)->count(),
            'ditutup'     => $items->filter(fn($i) => $i->lowongan && !$i->lowongan->status_aktif)->count(),
            'magang'      => $items->filter(fn($i) => $i->lowongan?->jenis_pekerjaan === 'magang')->count(),
            'freelance'   => $items->filter(fn($i) => $i->lowongan?->jenis_pekerjaan === 'freelance')->count(),
            'paruh_waktu' => $items->filter(fn($i) => $i->lowongan?->jenis_pekerjaan === 'paruh_waktu')->count(),
        ];
    }

    /**
     * Menerapkan filter query pada daftar lowongan tersimpan (PBI-25).
     */
    private function applySavedLowonganFilters(Builder $query, array $params): void
    {
        if (!empty($params['jenis_pekerjaan']) && $params['jenis_pekerjaan'] !== 'semua') {
            $query->whereHas('lowongan', fn(Builder $q) => $q->where('jenis_pekerjaan', $params['jenis_pekerjaan']));
        }

        if (!empty($params['kategori_id']) && $params['kategori_id'] !== 'semua') {
            $query->whereHas('lowongan', fn(Builder $q) => $q->where('kategori_id', (int) $params['kategori_id']));
        }

        if (!empty($params['kategori_slug']) && $params['kategori_slug'] !== 'semua') {
            $query->whereHas('lowongan.kategori', fn(Builder $q) => $q->where('slug', $params['kategori_slug']));
        }

        if (array_key_exists('status_aktif', $params) && $params['status_aktif'] !== null && $params['status_aktif'] !== '' && $params['status_aktif'] !== 'semua') {
            $statusParam = $params['status_aktif'];
            $isActiveFilter = in_array($statusParam, [true, 1, '1', 'true', 'aktif'], true);
            $isClosedFilter = in_array($statusParam, [false, 0, '0', 'false', 'ditutup', 'nonaktif'], true);

            if ($isActiveFilter || $isClosedFilter) {
                $query->whereHas('lowongan', fn(Builder $q) => $q->where('status_aktif', $isActiveFilter));
            }
        }

        $keyword = $params['search'] ?? $params['keyword'] ?? null;
        if (!empty($keyword)) {
            $term = '%' . trim((string) $keyword) . '%';
            $query->where(function (Builder $q) use ($term) {
                $q->where('catatan_pribadi', 'LIKE', $term)
                  ->orWhereHas('lowongan', function (Builder $l) use ($term) {
                      $l->where('judul_posisi', 'LIKE', $term)
                        ->orWhere('nama_perusahaan', 'LIKE', $term)
                        ->orWhereHas('penyedia', fn(Builder $p) => $p->where('nama_organisasi', 'LIKE', $term));
                  });
            });
        }
    }

    /**
     * Menyimpan lowongan ke daftar favorit / arsip minat karir mahasiswa (F-15).
     *
     * @param  \App\Models\MahasiswaProfile  $mahasiswa
     * @param  int  $lowonganId
     * @param  string|null  $catatanPribadi
     * @return \App\Models\LowonganTersimpan
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function saveLowongan(MahasiswaProfile $mahasiswa, int $lowonganId, ?string $catatanPribadi = null): LowonganTersimpan
    {
        $lowongan = Lowongan::find($lowonganId);

        if (!$lowongan || !$lowongan->isAktif()) {
            throw ValidationException::withMessages([
                'lowongan_id' => ['Lowongan tidak ditemukan atau sudah tidak aktif.'],
            ]);
        }

        $saved = LowonganTersimpan::updateOrCreate(
            [
                'mahasiswa_id' => $mahasiswa->id,
                'lowongan_id'  => $lowonganId,
            ],
            [
                'catatan_pribadi' => $catatanPribadi,
            ]
        );

        return $saved->load(['lowongan.penyedia', 'lowongan.kategori']);
    }

    /**
     * Mengubah catatan pribadi pada lowongan tersimpan (F-15).
     *
     * @param  \App\Models\MahasiswaProfile  $mahasiswa
     * @param  int  $lowonganId  Bisa ID lowongan atau ID record tersimpan
     * @param  string|null  $catatanPribadi
     * @return \App\Models\LowonganTersimpan
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function updateCatatanSimpanan(MahasiswaProfile $mahasiswa, int $lowonganId, ?string $catatanPribadi): LowonganTersimpan
    {
        // Cari berdasarkan lowongan_id terlebih dahulu, atau berdasarkan PK id
        $saved = LowonganTersimpan::where('mahasiswa_id', $mahasiswa->id)
            ->where(function ($q) use ($lowonganId) {
                $q->where('lowongan_id', $lowonganId)
                  ->orWhere('id', $lowonganId);
            })
            ->first();

        if (!$saved) {
            throw ValidationException::withMessages([
                'saved' => ['Data lowongan tersimpan tidak ditemukan.'],
            ]);
        }

        $saved->update([
            'catatan_pribadi' => $catatanPribadi,
        ]);

        return $saved->fresh()->load(['lowongan.penyedia', 'lowongan.kategori']);
    }

    /**
     * Menghapus lowongan dari daftar tersimpan (F-15).
     *
     * @param  \App\Models\MahasiswaProfile  $mahasiswa
     * @param  int  $lowonganId  Bisa ID lowongan atau ID record tersimpan
     * @return bool
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function deleteSavedLowongan(MahasiswaProfile $mahasiswa, int $lowonganId): bool
    {
        $saved = LowonganTersimpan::where('mahasiswa_id', $mahasiswa->id)
            ->where(function ($q) use ($lowonganId) {
                $q->where('lowongan_id', $lowonganId)
                  ->orWhere('id', $lowonganId);
            })
            ->first();

        if (!$saved) {
            throw ValidationException::withMessages([
                'saved' => ['Data lowongan tersimpan tidak ditemukan.'],
            ]);
        }

        return (bool) $saved->delete();
    }
}
