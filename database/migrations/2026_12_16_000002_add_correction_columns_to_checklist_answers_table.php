<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Koreksi manager atas poin NOT OK: catatan, foto bukti, pengoreksi, dan waktu.
     * Foto disimpan terkompresi di disk local (private).
     */
    public function up(): void
    {
        if (! Schema::hasColumn('checklist_answers', 'correction_note')) {
            Schema::table('checklist_answers', function (Blueprint $table) {
                $table->text('correction_note')->nullable()->after('remarks');
            });
        }

        if (! Schema::hasColumn('checklist_answers', 'correction_photo_path')) {
            Schema::table('checklist_answers', function (Blueprint $table) {
                $table->string('correction_photo_path', 255)->nullable()->after('correction_note');
            });
        }

        if (! Schema::hasColumn('checklist_answers', 'corrected_by')) {
            Schema::table('checklist_answers', function (Blueprint $table) {
                $table->foreignId('corrected_by')->nullable()->after('correction_photo_path')
                    ->constrained('users')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('checklist_answers', 'corrected_at')) {
            Schema::table('checklist_answers', function (Blueprint $table) {
                $table->timestamp('corrected_at')->nullable()->after('corrected_by');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('checklist_answers', 'corrected_at')) {
            Schema::table('checklist_answers', function (Blueprint $table) {
                $table->dropColumn('corrected_at');
            });
        }

        if (Schema::hasColumn('checklist_answers', 'corrected_by')) {
            Schema::table('checklist_answers', function (Blueprint $table) {
                $table->dropForeign(['corrected_by']);
                $table->dropColumn('corrected_by');
            });
        }

        if (Schema::hasColumn('checklist_answers', 'correction_photo_path')) {
            Schema::table('checklist_answers', function (Blueprint $table) {
                $table->dropColumn('correction_photo_path');
            });
        }

        if (Schema::hasColumn('checklist_answers', 'correction_note')) {
            Schema::table('checklist_answers', function (Blueprint $table) {
                $table->dropColumn('correction_note');
            });
        }
    }
};
