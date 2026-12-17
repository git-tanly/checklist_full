<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Arsip ikut menyimpan foto bukti staff dari jawaban versi tersebut.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('checklist_submission_revision_answers', 'photo_path')) {
            Schema::table('checklist_submission_revision_answers', function (Blueprint $table) {
                $table->string('photo_path', 255)->nullable()->after('remarks');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('checklist_submission_revision_answers', 'photo_path')) {
            Schema::table('checklist_submission_revision_answers', function (Blueprint $table) {
                $table->dropColumn('photo_path');
            });
        }
    }
};
