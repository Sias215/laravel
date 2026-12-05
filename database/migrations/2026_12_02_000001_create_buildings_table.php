<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buildings', function (Blueprint $table) {
            $table->comment('楼栋');
            $table->id()->comment('主键');
            $table->string('name', 50)->unique()->comment('楼栋名称');
            $table->string('code', 50)->nullable()->unique()->comment('楼宇代码');
            $table->unsignedSmallInteger('total_floors')->comment('总层数');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1启用 0停用');
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buildings');
    }
};
