<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jika true, surat jenis ini setelah ACC Waka dilanjutkan ke
     * Kepala Sekolah (status diajukan_ke_kepsek) sebelum disetujui.
     * Default false: ACC Waka adalah final.
     */
    public function up(): void
    {
        Schema::table('letter_types', function (Blueprint $table) {
            $table->boolean('requires_principal')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('letter_types', function (Blueprint $table) {
            $table->dropColumn('requires_principal');
        });
    }
};
