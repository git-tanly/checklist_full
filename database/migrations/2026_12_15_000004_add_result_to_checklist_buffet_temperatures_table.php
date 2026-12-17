<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hasil evaluasi suhu food saat submit: ok bila >= 65 °C, selainnya not_ok.
     * Baris lama di-backfill dengan aturan yang sama; std_min disimpan sebagai snapshot.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('checklist_buffet_temperatures', 'result')) {
            Schema::table('checklist_buffet_temperatures', function (Blueprint $table) {
                $table->enum('result', ['ok', 'not_ok'])->default('ok')->after('temperature');
            });
        }

        if (! Schema::hasColumn('checklist_buffet_temperatures', 'std_min')) {
            Schema::table('checklist_buffet_temperatures', function (Blueprint $table) {
                $table->decimal('std_min', 5, 2)->nullable()->after('result');
            });
        }

        DB::table('checklist_buffet_temperatures')->update([
            'std_min' => 65,
            'result' => DB::raw("CASE WHEN temperature >= 65 THEN 'ok' ELSE 'not_ok' END"),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('checklist_buffet_temperatures', 'std_min')) {
            Schema::table('checklist_buffet_temperatures', function (Blueprint $table) {
                $table->dropColumn('std_min');
            });
        }

        if (Schema::hasColumn('checklist_buffet_temperatures', 'result')) {
            Schema::table('checklist_buffet_temperatures', function (Blueprint $table) {
                $table->dropColumn('result');
            });
        }
    }
};
