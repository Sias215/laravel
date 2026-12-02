<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->comment('缴费记录');
            $table->id()->comment('主键');
            $table->foreignId('house_id')->comment('房屋')->constrained('houses')->restrictOnDelete();
            $table->unsignedBigInteger('admin_id')->nullable()->comment('经办人');
            $table->index('admin_id');
            $table->decimal('amount', 12, 2)->comment('实收金额');
            $table->string('payment_method', 20)->comment('支付方式：cash现金 wechat微信 alipay支付宝 bank银行转账 other其他');
            $table->timestamp('paid_at')->comment('缴费时间');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->timestamps();

            $table->index('paid_at');
        });

        Schema::create('bill_payment', function (Blueprint $table) {
            $table->comment('缴费与账单');
            $table->id()->comment('主键');
            $table->foreignId('payment_id')->comment('缴费记录')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('bill_id')->comment('账单')->constrained('bills')->restrictOnDelete();
            $table->decimal('amount', 12, 2)->comment('本账单核销金额');
            $table->timestamps();

            $table->unique('bill_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_payment');
        Schema::dropIfExists('payments');
    }
};
