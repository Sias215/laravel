<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_standards', function (Blueprint $table) {
            $table->dropColumn(['effective_date', 'expire_date', 'is_default']);
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->string('subject_type', 20)->default('house')->comment('对象：house房屋 vehicle车辆 storefront门面房');
            $table->unsignedBigInteger('subject_id')->nullable()->comment('对象主键');
        });

        if (Schema::hasColumn('bills', 'house_id')) {
            DB::table('bills')->whereNull('subject_id')->update([
                'subject_type' => 'house',
                'subject_id' => DB::raw('house_id'),
            ]);

            Schema::table('bills', function (Blueprint $table) {
                $table->dropUnique('bills_period_unique');
                $table->dropConstrainedForeignId('house_id');
            });
        }

        Schema::table('bills', function (Blueprint $table) {
            $table->unique(['subject_type', 'subject_id', 'fee_standard_id', 'year', 'month'], 'bills_period_unique');
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('subject_type', 20)->default('house')->comment('对象：house房屋 vehicle车辆 storefront门面房');
            $table->unsignedBigInteger('subject_id')->nullable()->comment('对象主键');
        });

        if (Schema::hasColumn('payments', 'house_id')) {
            DB::table('payments')->whereNull('subject_id')->update([
                'subject_type' => 'house',
                'subject_id' => DB::raw('house_id'),
            ]);

            Schema::table('payments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('house_id');
            });
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['subject_type', 'subject_id']);
            $table->dropColumn(['subject_type', 'subject_id']);
            $table->foreignId('house_id')->nullable()->constrained('houses')->restrictOnDelete();
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->dropUnique('bills_period_unique');
            $table->dropIndex(['subject_type', 'subject_id']);
            $table->dropColumn(['subject_type', 'subject_id']);
            $table->foreignId('house_id')->nullable()->constrained('houses')->restrictOnDelete();
            $table->unique(['house_id', 'fee_standard_id', 'year', 'month'], 'bills_period_unique');
        });

        Schema::table('fee_standards', function (Blueprint $table) {
            $table->date('effective_date')->nullable();
            $table->date('expire_date')->nullable();
            $table->boolean('is_default')->default(false);
        });
    }
};
