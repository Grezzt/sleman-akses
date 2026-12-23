<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_confirmations', function (Blueprint $table) {
            $table->id();
            $table->string('uuid', 36)->unique();
            $table->foreignId('map_location_id')->constrained('map_locations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20);
            $table->text('comment')->nullable();
            $table->text('photo_url')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->foreignId('hidden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hidden_at')->nullable();
            $table->unsignedBigInteger('crdt_clock')->default(0);
            $table->string('crdt_node_id', 100)->nullable();
            $table->timestamps();

            $table->unique(['map_location_id', 'user_id']);
            $table->index(['map_location_id', 'is_visible', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_confirmations');
    }
};
