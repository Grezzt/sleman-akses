<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('map_location_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('map_location_id')->constrained('map_locations')->cascadeOnDelete();
            $table->foreignId('facility_feedback_id')->nullable()->constrained('facility_feedbacks')->nullOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['map_location_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('map_location_histories');
    }
};
