<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->date('valid_until')->nullable()->comment('有效期')->after('move_in_date');
            $table->index(['status', 'valid_until'], 'houses_status_valid_until_index');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('fee_standard_id')->nullable()->comment('收费标准')->after('subject_id')->constrained('fee_standards')->restrictOnDelete();
            $table->date('previous_valid_until')->nullable()->comment('缴费前有效期')->after('fee_standard_id');
            $table->date('valid_until')->nullable()->comment('缴费后有效期')->after('previous_valid_until');
            $table->date('period_start')->nullable()->comment('收费开始')->after('valid_until');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fee_standard_id');
            $table->dropColumn(['previous_valid_until', 'valid_until', 'period_start']);
        });

        Schema::table('houses', function (Blueprint $table) {
            $table->dropIndex('houses_status_valid_until_index');
            $table->dropColumn('valid_until');
        });
    }
};
