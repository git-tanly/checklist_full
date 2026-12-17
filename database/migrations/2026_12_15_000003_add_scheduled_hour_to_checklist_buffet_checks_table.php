<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu slot jam penuh per area per tanggal bisnis: kolom turunan
     * `scheduled_hour` + unique (section_id, date, scheduled_hour)
     * mencegah dua pengisian dalam jam yang sama (mis. 11:30 dan 11:40).
     */
    public function up(): void
    {
        if (! Schema::hasColumn('checklist_buffet_checks', 'scheduled_hour')) {
            Schema::table('checklist_buffet_checks', function (Blueprint $table) {
                $table->tinyInteger('scheduled_hour')->nullable()->after('scheduled_time');
            });
        }

        // Backfill dari jam pilihan yang sudah tersimpan.
        DB::table('checklist_buffet_checks')
            ->whereNull('scheduled_hour')
            ->orderBy('id')
            ->eachById(function ($row) {
                $hour = (int) substr((string) $row->scheduled_time, 0, 2);
                DB::table('checklist_buffet_checks')->where('id', $row->id)->update(['scheduled_hour' => $hour]);
            });

        // Duplikat historis dalam satu slot jam yang sama (mis. hasil reject
        // yang diisi ulang persis di jam yang sama) tidak boleh menghapus
        // riwayat. Baris duplikat kedua ke atas dibiarkan scheduled_hour NULL
        // agar unique index hanya mengunci satu baris per slot. MySQL/SQLite
        // memperlakukan NULL sebagai nilai berbeda pada unique index.
        $duplicates = DB::table('checklist_buffet_checks')
            ->select('section_id', 'date', 'scheduled_hour', DB::raw('MIN(id) as keep_id'))
            ->whereNotNull('scheduled_hour')
            ->groupBy('section_id', 'date', 'scheduled_hour')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            DB::table('checklist_buffet_checks')
                ->where('section_id', $duplicate->section_id)
                ->whereDate('date', $duplicate->date)
                ->where('scheduled_hour', $duplicate->scheduled_hour)
                ->where('id', '!=', $duplicate->keep_id)
                ->update(['scheduled_hour' => null]);
        }

        if (! Schema::hasIndex('checklist_buffet_checks', 'checklist_buffet_checks_slot_unique')) {
            Schema::table('checklist_buffet_checks', function (Blueprint $table) {
                $table->unique(['section_id', 'date', 'scheduled_hour'], 'checklist_buffet_checks_slot_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('checklist_buffet_checks', 'checklist_buffet_checks_slot_unique')) {
            Schema::table('checklist_buffet_checks', function (Blueprint $table) {
                $table->dropUnique('checklist_buffet_checks_slot_unique');
            });
        }

        if (Schema::hasColumn('checklist_buffet_checks', 'scheduled_hour')) {
            Schema::table('checklist_buffet_checks', function (Blueprint $table) {
                $table->dropColumn('scheduled_hour');
            });
        }
    }
};
