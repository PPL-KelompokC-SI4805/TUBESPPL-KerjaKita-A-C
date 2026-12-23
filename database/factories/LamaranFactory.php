<?php

namespace Database\Factories;

use App\Models\Lamaran;
use App\Models\Lowongan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data dummy untuk tabel lamaran (M6 & PBI-26).
 *
 * Contoh:
 *   Lamaran::factory()->create();
 *   Lamaran::factory()->ditinjau()->create();
 *   Lamaran::factory()->diterima('Selamat, lanjut tahap wawancara!')->create();
 *   Lamaran::factory()->ditolak('Kualifikasi belum sesuai kebutuhan.')->create();
 *   Lamaran::factory()->dibatalkan()->create();
 *
 * @extends Factory<Lamaran>
 */
class LamaranFactory extends Factory
{
    protected $model = Lamaran::class;

    /**
     * State default lamaran yang baru dikirim oleh mahasiswa.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lowongan_id'      => Lowongan::factory(),
            'mahasiswa_id'     => MahasiswaProfileFactory::new(),
            'surat_lamaran'    => fake()->paragraph(),
            'cv_snapshot_path' => null,
            'status_lamaran'   => Lamaran::STATUS_TERKIRIM,
            'catatan_penyedia' => null,
        ];
    }

    /**
     * Lamaran dengan status tertentu dan catatan feedback opsional dari penyedia.
     */
    public function berstatus(string $status, ?string $catatan = null): static
    {
        return $this->state(fn () => array_filter([
            'status_lamaran'   => $status,
            'catatan_penyedia' => $catatan,
        ], fn ($nilai) => $nilai !== null));
    }

    /**
     * Lamaran sedang ditinjau oleh penyedia lowongan.
     */
    public function ditinjau(?string $catatan = null): static
    {
        return $this->berstatus(Lamaran::STATUS_DITINJAU, $catatan);
    }

    /**
     * Lamaran diterima oleh penyedia lowongan beserta keterangan opsional.
     */
    public function diterima(?string $catatan = null): static
    {
        return $this->berstatus(Lamaran::STATUS_DITERIMA, $catatan);
    }

    /**
     * Lamaran ditolak oleh penyedia lowongan beserta alasan opsional.
     */
    public function ditolak(?string $alasan = null): static
    {
        return $this->berstatus(Lamaran::STATUS_DITOLAK, $alasan);
    }

    /**
     * Lamaran yang sudah dibatalkan oleh mahasiswa.
     */
    public function dibatalkan(): static
    {
        return $this->state(fn () => [
            'status_lamaran'   => Lamaran::STATUS_DIBATALKAN,
            'cv_snapshot_path' => null,
            'catatan_penyedia' => null,
        ]);
    }

    /**
     * Menambahkan catatan atau feedback dari penyedia pada lamaran.
     */
    public function denganCatatan(?string $catatan = null): static
    {
        return $this->state(fn () => [
            'catatan_penyedia' => $catatan ?? fake()->sentence(10),
        ]);
    }

    /**
     * Lamaran yang menyimpan snapshot CV pada path tertentu.
     */
    public function denganSnapshotCv(string $path = 'lamaran_cv/lamaran_dummy.pdf'): static
    {
        return $this->state(fn () => ['cv_snapshot_path' => $path]);
    }
}
