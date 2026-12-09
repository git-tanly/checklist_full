<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penanda 7 item default buffet sudah pernah di-seed.
     * Mencegah seed ulang setelah admin sengaja menghapus semua item.
     */
    public function up(): void
    {
        Schema::table('checklist_sections', function (Blueprint $table) {
            $table->timestamp('buffet_template_seeded_at')->nullable()->after('is_buffet');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('checklist_sections', 'buffet_template_seeded_at')) {
            Schema::table('checklist_sections', function (Blueprint $table) {
                $table->dropColumn('buffet_template_seeded_at');
            });
        }
    }
};
