<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->comment('账单');
            $table->id()->comment('主键');
            $table->foreignId('house_id')->comment('房屋')->constrained('houses')->restrictOnDelete();
            $table->foreignId('fee_standard_id')->comment('收费标准')->constrained('fee_standards')->restrictOnDelete();
            $table->unsignedSmallInteger('year')->comment('账单年份');
            $table->unsignedTinyInteger('month')->comment('账单月份');
            $table->decimal('amount', 12, 2)->comment('应收金额');
            $table->decimal('area', 8, 2)->nullable()->comment('计费面积快照，按面积计费时记录');
            $table->date('due_date')->comment('最晚缴费日');
            $table->string('status', 20)->default('unpaid')->comment('状态：unpaid未缴 paid已缴 partial部分缴纳 cancelled已取消');
            $table->timestamp('paid_at')->nullable()->comment('缴费时间');
            $table->decimal('paid_amount', 12, 2)->default(0)->comment('已缴金额');
            $table->timestamps();

            $table->unique(['house_id', 'fee_standard_id', 'year', 'month'], 'bills_period_unique');
            $table->index(['year', 'month']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bills');
    }
};
