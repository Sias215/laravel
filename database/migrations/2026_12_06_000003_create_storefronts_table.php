<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storefronts', function (Blueprint $table) {
            $table->comment('门面房');
            $table->id()->comment('主键');
            $table->unsignedInteger('serial_no')->nullable()->comment('序号');
            $table->string('door_no', 50)->unique()->comment('门牌号');
            $table->string('shop_name', 100)->nullable()->comment('店铺名称');
            $table->decimal('area', 10, 2)->nullable()->comment('房屋面积，平方米');
            $table->string('contact_name', 100)->nullable()->comment('联系人');
            $table->string('phone', 30)->nullable()->comment('电话');
            $table->date('paid_until')->nullable()->comment('交费期限');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->timestamps();

            $table->index('shop_name');
            $table->index('contact_name');
            $table->index('phone');
            $table->index('paid_until');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storefronts');
    }
};
