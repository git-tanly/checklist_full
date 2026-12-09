<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tandai section sebagai area buffet.
     */
    public function up(): void
    {
        Schema::table('checklist_sections', function (Blueprint $table) {
            $table->boolean('is_buffet')->default(false)->after('is_active');
            $table->index(['restaurant_id', 'is_buffet', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('checklist_sections', function (Blueprint $table) {
            $table->dropIndex(['restaurant_id', 'is_buffet', 'is_active']);
        });

        if (Schema::hasColumn('checklist_sections', 'is_buffet')) {
            Schema::table('checklist_sections', function (Blueprint $table) {
                $table->dropColumn('is_buffet');
            });
        }
    }
};
