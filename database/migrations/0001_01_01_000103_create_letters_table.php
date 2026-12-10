<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained();
            $table->foreignId('letter_type_id')->constrained();
            $table->foreignId('created_by')->constrained('users');
            $table->enum('mode', ['form', 'upload']);
            $table->string('title');
            $table->json('content')->nullable();
            $table->string('file_path')->nullable();
            $table->date('activity_date_start')->nullable();
            $table->date('activity_date_end')->nullable();
            $table->string('location')->nullable();
            // diajukan_ke_kepsek: langkah Kepala Sekolah setelah Waka
            // (keputusan pemilik proyek; brief awal §4.3 hanya sampai Waka).
            $table->enum('status', [
                'draft',
                'diajukan_ke_pembina',
                'diajukan_ke_waka',
                'diajukan_ke_kepsek',
                'revisi',
                'disetujui',
                'ditolak',
                'dicetak',
            ])->default('draft')->index();
            $table->enum('current_step', ['pembina', 'waka', 'kepsek'])->nullable();
            $table->string('letter_number')->nullable()->unique();
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->dateTime('printed_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letters');
    }
};
