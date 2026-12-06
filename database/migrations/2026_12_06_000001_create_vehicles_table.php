<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->comment('车辆信息');
            $table->id()->comment('主键');
            $table->string('code', 20)->unique()->comment('编号');
            $table->string('owner_name', 100)->nullable()->comment('姓名');
            $table->date('valid_until')->nullable()->comment('有效期');
            $table->string('phone', 30)->nullable()->comment('联系方式');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->timestamps();

            $table->index('owner_name');
            $table->index('phone');
            $table->index('valid_until');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
