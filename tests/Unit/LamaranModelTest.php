<?php

namespace Tests\Unit;

use App\Models\Lamaran;
use PHPUnit\Framework\TestCase;

/**
 * Unit test murni untuk aturan bisnis pada model Lamaran (M6 & PBI-26).
 */
class LamaranModelTest extends TestCase
{
    public function test_lamaran_hanya_bisa_diubah_saat_berstatus_terkirim(): void
    {
        $terkirim = new Lamaran(['status_lamaran' => Lamaran::STATUS_TERKIRIM]);
        $this->assertTrue($terkirim->bisaDiubah());

        $statusTerkunci = [
            Lamaran::STATUS_DITINJAU,
            Lamaran::STATUS_DITERIMA,
            Lamaran::STATUS_DITOLAK,
            Lamaran::STATUS_DIBATALKAN,
        ];

        foreach ($statusTerkunci as $status) {
            $lamaran = new Lamaran(['status_lamaran' => $status]);
            $this->assertFalse($lamaran->bisaDiubah(), "Status {$status} seharusnya tidak bisa diubah mahasiswa.");
        }
    }

    public function test_daftar_status_penyedia_tidak_memuat_status_dibatalkan(): void
    {
        $this->assertContains(Lamaran::STATUS_TERKIRIM, Lamaran::STATUS_PENYEDIA);
        $this->assertContains(Lamaran::STATUS_DITINJAU, Lamaran::STATUS_PENYEDIA);
        $this->assertContains(Lamaran::STATUS_DITERIMA, Lamaran::STATUS_PENYEDIA);
        $this->assertContains(Lamaran::STATUS_DITOLAK, Lamaran::STATUS_PENYEDIA);
        $this->assertNotContains(Lamaran::STATUS_DIBATALKAN, Lamaran::STATUS_PENYEDIA);
    }
}
