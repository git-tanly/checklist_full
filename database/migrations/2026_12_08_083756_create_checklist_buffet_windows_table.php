<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jam operasional buffet. `restaurant_id = NULL` = default global.
     */
    public function up(): void
    {
        Schema::create('checklist_buffet_windows', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restaurant_id')->nullable()->constrained()->cascadeOnDelete();

            $table->time('start_time');
            $table->time('end_time'); // end_time < start_time berarti lintas tengah malam.
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['restaurant_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checklist_buffet_windows');
    }
};
