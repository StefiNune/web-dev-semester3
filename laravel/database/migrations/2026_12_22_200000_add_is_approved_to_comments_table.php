<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            // NULL — ожидает решения, true — принят, false — отклонён.
            $table->boolean('is_approved')->nullable()->index();
        });

        // Сохраняем видимость ранее опубликованных комментариев.
        DB::table('comments')->update(['is_approved' => true]);
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropIndex(['is_approved']);
            $table->dropColumn('is_approved');
        });
    }
};
