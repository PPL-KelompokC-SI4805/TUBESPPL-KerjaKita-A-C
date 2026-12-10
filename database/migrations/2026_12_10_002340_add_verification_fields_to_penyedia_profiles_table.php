
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penyedia_profiles', function (Blueprint $table) {
            $table->string('status_verifikasi')
                ->default('pending')
                ->after('logo_path');

            $table->text('catatan_verifikasi')
                ->nullable()
                ->after('status_verifikasi');

            $table->timestamp('verified_at')
                ->nullable()
                ->after('catatan_verifikasi');
        });
    }

    public function down(): void
    {
        Schema::table('penyedia_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'status_verifikasi',
                'catatan_verifikasi',
                'verified_at',
            ]);
        });
    }
};
