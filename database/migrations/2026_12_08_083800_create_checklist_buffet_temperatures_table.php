<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Item 8: log suhu per food (repeatable, nama food diketik manual).
     */
    public function up(): void
    {
        Schema::create('checklist_buffet_temperatures', function (Blueprint $table) {
            $table->id();

            $table->foreignId('buffet_check_id')->constrained('checklist_buffet_checks')->cascadeOnDelete();

            $table->string('food_name', 120);
            $table->decimal('temperature', 5, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['buffet_check_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checklist_buffet_temperatures');
    }
};
