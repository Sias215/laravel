<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('receipt_no', 32)->nullable()->unique()->comment('收据编号');
            $table->string('receipt_path', 255)->nullable()->comment('收据 PDF 相对路径');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['receipt_no']);
            $table->dropColumn(['receipt_no', 'receipt_path']);
        });
    }
};
