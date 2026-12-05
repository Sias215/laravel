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
            $table->string('community_code', 20)->nullable()->comment('管理区');
            $table->string('room_code', 30)->nullable()->comment('房间代码');
            $table->string('unit', 20)->comment('单元');
            $table->unsignedSmallInteger('floor')->comment('楼层');
            $table->string('room_number', 20)->comment('房号');
            $table->decimal('area', 8, 2)->comment('建筑面积，平方米');
            $table->string('owner_name', 255)->nullable()->comment('客户名称，多个用英文逗号分隔');
            $table->string('owner_phone', 255)->nullable()->comment('联系方式，多个用英文逗号分隔');
            $table->string('id_card', 30)->nullable()->comment('身份证');
            $table->date('move_in_date')->nullable()->comment('入伙日期');
            $table->decimal('electric_meter', 10, 2)->nullable()->comment('电表底数');
            $table->decimal('water_meter', 10, 2)->nullable()->comment('水表底数');
            $table->string('house_type', 30)->default('')->comment('户型');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1启用 0停用');
            $table->timestamps();

            $table->unique(['building_id', 'unit', 'room_number'], 'houses_room_unique');
            $table->index('room_number');
            $table->index('room_code');
            $table->index('owner_name');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('houses');
    }
};
