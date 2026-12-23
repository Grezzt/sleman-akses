<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->unsignedBigInteger('crdt_clock')->default(0)->after('uuid');
            $table->string('crdt_node_id', 100)->nullable()->after('crdt_clock');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn(['crdt_clock', 'crdt_node_id']);
        });
    }
};
