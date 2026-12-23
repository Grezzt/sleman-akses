<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->json('moderation_flags')->nullable()->after('photo_url');
            $table->unsignedTinyInteger('integrity_score')->nullable()->after('moderation_flags');
            $table->foreignId('duplicate_of_report_id')
                ->nullable()
                ->after('integrity_score')
                ->constrained('reports')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('duplicate_of_report_id');
            $table->dropColumn(['moderation_flags', 'integrity_score']);
        });
    }
};
