<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foto bukti staff untuk jawaban NOT OK (terkompresi, disk local private).
     * Terpisah dari correction_photo_path milik koreksi manager.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('checklist_answers', 'photo_path')) {
            Schema::table('checklist_answers', function (Blueprint $table) {
                $table->string('photo_path', 255)->nullable()->after('remarks');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('checklist_answers', 'photo_path')) {
            Schema::table('checklist_answers', function (Blueprint $table) {
                $table->dropColumn('photo_path');
            });
        }
    }
};
