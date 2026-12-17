<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Threshold suhu Food Temperature buffet diturunkan dari 65 °C menjadi 60 °C.
     * Seluruh baris historis dihitung ulang dari temperature aktual agar
     * result/std_min konsisten dengan standar baru.
     */
    public function up(): void
    {
        DB::table('checklist_buffet_temperatures')->update([
            'std_min' => 60,
            'result' => DB::raw("CASE WHEN temperature >= 60 THEN 'ok' ELSE 'not_ok' END"),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('checklist_buffet_temperatures')->update([
            'std_min' => 65,
            'result' => DB::raw("CASE WHEN temperature >= 65 THEN 'ok' ELSE 'not_ok' END"),
        ]);
    }
};
