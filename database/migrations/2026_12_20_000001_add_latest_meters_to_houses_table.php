<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->decimal('latest_electric_meter', 10, 2)->nullable()->comment('今年最近电表数')->after('water_meter');
            $table->decimal('latest_water_meter', 10, 2)->nullable()->comment('今年最近水表数')->after('latest_electric_meter');
        });
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropColumn(['latest_electric_meter', 'latest_water_meter']);
        });
    }
};
