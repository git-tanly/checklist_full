<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jawaban item 1-7 (yes/no) beserta snapshot pertanyaan.
     */
    public function up(): void
    {
        Schema::create('checklist_buffet_answers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('buffet_check_id')->constrained('checklist_buffet_checks')->cascadeOnDelete();
            $table->foreignId('question_id')->nullable()->constrained('checklist_questions')->nullOnDelete();

            $table->boolean('answer_boolean');
            $table->text('remarks')->nullable();
            $table->enum('result', ['ok', 'not_ok']);

            // Snapshot pertanyaan saat pengisian.
            $table->text('check_point');
            $table->text('key_check_point')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            $table->unique(['buffet_check_id', 'question_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checklist_buffet_answers');
    }
};
