<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('map_locations', function (Blueprint $table) {
            $table->text('photo_url')->nullable()->after('facility_type');
            $table->timestamp('inactive_at')->nullable()->after('photo_url');
            $table->text('inactive_reason')->nullable()->after('inactive_at');
            $table->unsignedBigInteger('inactive_feedback_id')->nullable()->index()->after('inactive_reason');
            $table->timestamp('community_recommended_at')->nullable()->after('inactive_feedback_id');
        });
    }

    public function down(): void
    {
        Schema::table('map_locations', function (Blueprint $table) {
            $table->dropColumn([
                'photo_url',
                'inactive_at',
                'inactive_reason',
                'inactive_feedback_id',
                'community_recommended_at',
            ]);
        });
    }
};
