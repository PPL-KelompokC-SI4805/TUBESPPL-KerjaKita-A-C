<?php

namespace App\Console\Commands;

use App\Models\Lowongan;
use Illuminate\Console\Command;

class TutupLowonganKedaluwarsa extends Command
{
    protected $signature = 'app:tutup-lowongan-kedaluwarsa';

    protected $description = 'Menutup otomatis lowongan yang sudah melewati tanggal deadline';

    public function handle(): int
    {
        $lowonganKedaluwarsa = Lowongan::where('status_aktif', true)
            ->whereNotNull('tanggal_deadline')
            ->whereDate('tanggal_deadline', '<', now()->toDateString())
            ->get();

        $jumlahDitutup = 0;

        foreach ($lowonganKedaluwarsa as $lowongan) {
            if ($lowongan->tutup()) {
                $jumlahDitutup++;
            }
        }

        $this->info("Berhasil menutup {$jumlahDitutup} lowongan kedaluwarsa.");

        return self::SUCCESS;
    }
}
