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
        $jumlahDitutup = Lowongan::tutupKedaluwarsa();

        $this->info("Berhasil menutup {$jumlahDitutup} lowongan kedaluwarsa.");

        return self::SUCCESS;
    }
}
