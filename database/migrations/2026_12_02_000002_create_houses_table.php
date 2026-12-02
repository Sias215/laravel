<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('houses', function (Blueprint $table) {
            $table->comment('房屋');
            $table->id()->comment('主键');
            $table->foreignId('building_id')->comment('楼栋')->constrained('buildings')->restrictOnDelete();
            $table->string('unit', 20)->comment('单元');
            $table->unsignedSmallInteger('floor')->comment('楼层');
            $table->string('room_number', 20)->comment('房号');
            $table->decimal('area', 8, 2)->comment('建筑面积，平方米');
            $table->string('owner_name', 50)->nullable()->comment('业主姓名');
            $table->string('owner_phone', 20)->nullable()->comment('业主电话');
            $table->string('house_type', 30)->comment('户型');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1启用 0停用');
            $table->timestamps();

            $table->unique(['building_id', 'unit', 'room_number'], 'houses_room_unique');
            $table->index('room_number');
            $table->index('owner_name');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('houses');
    }
};
