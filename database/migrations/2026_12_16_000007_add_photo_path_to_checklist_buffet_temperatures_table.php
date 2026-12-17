<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foto bukti staff untuk food yang suhunya di bawah standar.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('checklist_buffet_temperatures', 'photo_path')) {
            Schema::table('checklist_buffet_temperatures', function (Blueprint $table) {
                $table->string('photo_path', 255)->nullable()->after('std_min');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('checklist_buffet_temperatures', 'photo_path')) {
            Schema::table('checklist_buffet_temperatures', function (Blueprint $table) {
                $table->dropColumn('photo_path');
            });
        }
    }
};
