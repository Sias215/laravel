<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->string('storage_room_no', 50)->nullable()->comment('储藏室号')->after('house_type');
            $table->string('parking_space_no', 50)->nullable()->comment('车位号')->after('storage_room_no');
        });
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropColumn(['storage_room_no', 'parking_space_no']);
        });
    }
};
