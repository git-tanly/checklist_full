<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Arsip snapshot submission saat ditolak manager. Submission aktif tetap
     * satu baris per (outlet, section, tanggal, sesi); riwayat penolakan
     * dan jawaban NOT OK versi awal dipertahankan di tabel ini.
     */
    public function up(): void
    {
        Schema::create('checklist_submission_revisions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('submission_id')->constrained('checklist_submissions')->cascadeOnDelete();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('checklist_sections')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();

            $table->enum('session_type', ['breakfast', 'lunch', 'dinner']);
            $table->date('date'); // Tanggal bisnis pengisian yang diarsipkan.
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('rejected');

            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();

            $table->timestamps();

            $table->index(['submission_id', 'rejected_at']);
            $table->index(['restaurant_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checklist_submission_revisions');
    }
};
