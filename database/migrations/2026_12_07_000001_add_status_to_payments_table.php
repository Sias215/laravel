<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1有效 0无效')->index();
        });

        Schema::table('bill_payment', function (Blueprint $table) {
            $table->dropUnique(['bill_id']);
            $table->index('bill_id');
        });
    }

    public function down(): void
    {
        Schema::table('bill_payment', function (Blueprint $table) {
            $table->dropIndex(['bill_id']);
            $table->unique('bill_id');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });
    }
};
