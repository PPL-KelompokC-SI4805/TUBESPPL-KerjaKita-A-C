<?php

namespace Tests\Feature;

use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\MahasiswaProfile;
use App\Models\User;
use Carbon\Carbon;
use Database\Factories\MahasiswaProfileFactory;
use Database\Factories\PenyediaProfileFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-20: Dashboard Statistik & Overview Mahasiswa.
 */
class DashboardStatistikTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatMahasiswa(?MahasiswaProfileFactory $factory = null): MahasiswaProfile
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Ilham Mahasiswa']);

        return ($factory ?? MahasiswaProfileFactory::new())
            ->create(['user_id' => $user->id, 'nama_lengkap' => 'Ilham Mahasiswa']);
    }

    public function test_dashboard_tidak_error_untuk_mahasiswa_yang_belum_punya_profil(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Tanpa Profil']);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('dusk="panel-statistik"', false);

        $this->assertDatabaseHas('mahasiswa_profiles', [
            'user_id'      => $user->id,
            'nama_lengkap' => 'Tanpa Profil',
        ]);
    }

    public function test_sapaan_mengikuti_waktu_setempat(): void
    {
        $mhs = $this->buatMahasiswa();

        $cases = [
            '2026-12-20 07:30:00' => 'Selamat pagi',
            '2026-12-20 12:00:00' => 'Selamat siang',
            '2026-12-20 16:45:00' => 'Selamat sore',
            '2026-12-20 20:15:00' => 'Selamat malam',
        ];

        foreach ($cases as $waktu => $sapaan) {
            Carbon::setTestNow(Carbon::parse($waktu, config('app.timezone')));
            $this->actingAs($mhs->user)->get('/dashboard')->assertSee($sapaan);
        }
    }

    public function test_kartu_kelengkapan_menampilkan_langkah_berikutnya(): void
    {
        $mhs = $this->buatMahasiswa(MahasiswaProfileFactory::new()->kosong());

        // Hanya nama lengkap terisi: item pertama yang kosong adalah NIM
        $this->actingAs($mhs->user)->get('/dashboard')
            ->assertSee('Berikutnya: lengkapi NIM')
            ->assertDontSee('Profil siap dilirik mitra');
    }

    public function test_profil_lengkap_tidak_menampilkan_langkah_berikutnya(): void
    {
        $mhs = $this->buatMahasiswa(MahasiswaProfileFactory::new()->lengkap());

        $this->actingAs($mhs->user)->get('/dashboard')
            ->assertSee('Profil siap dilirik mitra')
            ->assertDontSee('Berikutnya: lengkapi');
    }

    public function test_item_checklist_yang_belum_diisi_mengarah_ke_halaman_profil(): void
    {
        $mhs = $this->buatMahasiswa(MahasiswaProfileFactory::new()->kosong());

        $this->actingAs($mhs->user)->get('/dashboard')
            ->assertSee('title="Lengkapi NIM di halaman profil"', false)
            ->assertSee('href="' . route('mahasiswa.profil') . '"', false);
    }

    public function test_badge_status_lamaran_memiliki_warna_berbeda(): void
    {
        $mhs = $this->buatMahasiswa();
        $penyedia = PenyediaProfileFactory::new()->create();

        $warna = [
            Lamaran::STATUS_DITERIMA => 'bg-emerald-50',
            Lamaran::STATUS_DITINJAU => 'bg-amber-50',
            Lamaran::STATUS_DITOLAK  => 'bg-red-50',
        ];

        $lamaranIds = [];
        foreach (array_keys($warna) as $status) {
            $lowongan = Lowongan::factory()->create(['penyedia_id' => $penyedia->id]);
            $lamaranIds[$status] = Lamaran::create([
                'lowongan_id'    => $lowongan->id,
                'mahasiswa_id'   => $mhs->id,
                'surat_lamaran'  => 'Saya tertarik.',
                'status_lamaran' => $status,
            ])->id;
        }

        $html = $this->actingAs($mhs->user)->get('/dashboard')->assertOk()->getContent();

        foreach ($warna as $status => $kelas) {
            $this->assertMatchesRegularExpression(
                '/dusk="status-lamaran-' . $lamaranIds[$status] . '" class="[^"]*' . $kelas . '/',
                $html,
                "Badge status {$status} harus berwarna {$kelas}"
            );
        }
    }
}
