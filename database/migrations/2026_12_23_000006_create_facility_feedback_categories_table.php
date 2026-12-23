<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_feedback_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('label', 150);
            $table->string('action_type', 30)->default('review');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('facility_feedback_categories')->insert([
            ['code' => 'not_exist', 'label' => 'Fasilitas sudah tidak ada', 'action_type' => 'deactivate', 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'not_relevant', 'label' => 'Fasilitas sudah tidak relevan', 'action_type' => 'deactivate', 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'not_accessible', 'label' => 'Fasilitas tidak dapat diakses lagi', 'action_type' => 'deactivate', 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'condition_changed', 'label' => 'Kondisi fasilitas berubah atau rusak', 'action_type' => 'update_info', 'sort_order' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'photo_outdated', 'label' => 'Foto tidak sesuai kondisi terkini', 'action_type' => 'update_photo', 'sort_order' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'location_wrong', 'label' => 'Nama, alamat, atau koordinat tidak sesuai', 'action_type' => 'update_info', 'sort_order' => 6, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'category_wrong', 'label' => 'Kategori fasilitas keliru', 'action_type' => 'update_info', 'sort_order' => 7, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'other', 'label' => 'Lainnya', 'action_type' => 'review', 'sort_order' => 8, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_feedback_categories');
    }
};
