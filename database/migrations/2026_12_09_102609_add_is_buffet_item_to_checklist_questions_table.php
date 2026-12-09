<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bedakan pertanyaan checklist operational (false) dari item buffet (true).
     *
     * Sebelum kolom ini ada, semua pertanyaan pada section buffet adalah item
     * buffet. Backfill menjaga data lama tetap terbaca sebagai item buffet.
     */
    public function up(): void
    {
        Schema::table('checklist_questions', function (Blueprint $table) {
            $table->boolean('is_buffet_item')->default(false)->after('answer_type');
            $table->index(
                ['section_id', 'is_buffet_item', 'is_active'],
                'checklist_questions_buffet_item_index'
            );
        });

        DB::table('checklist_questions')
            ->whereIn('section_id', function ($query) {
                $query->select('id')->from('checklist_sections')->where('is_buffet', true);
            })
            ->update(['is_buffet_item' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('checklist_questions', 'is_buffet_item')) {
            return;
        }

        Schema::table('checklist_questions', function (Blueprint $table) {
            $table->dropIndex('checklist_questions_buffet_item_index');
        });

        Schema::table('checklist_questions', function (Blueprint $table) {
            $table->dropColumn('is_buffet_item');
        });
    }
};
