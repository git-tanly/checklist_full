<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu baris = satu kali pengisian buffet pada satu area/section.
     * Sengaja TANPA unique: area boleh diisi berkali-kali dalam sehari.
     */
    public function up(): void
    {
        Schema::create('checklist_buffet_checks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('checklist_sections')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();

            $table->date('date');
            $table->time('scheduled_time'); // jam yang dipilih staff.
            $table->timestamp('checked_at'); // jam aktual submit.

            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();

            $table->timestamps();

            $table->index(['section_id', 'date']);
            $table->index(['restaurant_id', 'date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checklist_buffet_checks');
    }
};
