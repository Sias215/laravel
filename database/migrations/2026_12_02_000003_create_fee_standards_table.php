<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_standards', function (Blueprint $table) {
            $table->comment('收费标准');
            $table->id()->comment('主键');
            $table->string('name', 50)->unique()->comment('费用名称');
            $table->string('type', 20)->comment('类型：property物业费 garbage垃圾费 parking停车费 other其他');
            $table->string('charge_method', 20)->comment('计费方式：area按面积 fixed固定金额 quantity按数量');
            $table->decimal('unit_price', 10, 2)->nullable()->comment('单价，按面积或按数量时使用');
            $table->decimal('fixed_amount', 10, 2)->nullable()->comment('固定金额，固定收费时使用');
            $table->string('cycle', 20)->default('month')->comment('收费周期：month按月');
            $table->date('effective_date')->comment('生效日期');
            $table->date('expire_date')->nullable()->comment('失效日期，空表示长期有效');
            $table->boolean('is_default')->default(false)->comment('是否参与全年生成：1是 0否');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1启用 0停用');
            $table->timestamps();

            $table->index('type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_standards');
    }
};
