<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_number_sequences', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('year');
            $table->foreignId('letter_type_id')->constrained();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['year', 'letter_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_number_sequences');
    }
};
