<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// PBI-24: Menutup otomatis lowongan yang melewati tanggal deadline.
Schedule::command('app:tutup-lowongan-kedaluwarsa')->daily();
