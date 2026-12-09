<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $unique = collect(Schema::getIndexes('bill_payment'))->first(function (array $index): bool {
            return ($index['unique'] ?? false)
                && ! ($index['primary'] ?? false)
                && ($index['columns'] ?? []) === ['bill_id'];
        });

        if ($unique !== null) {
            Schema::table('bill_payment', function (Blueprint $table) use ($unique) {
                $table->dropUnique($unique['name']);
            });
        }

        $hasBillIndex = collect(Schema::getIndexes('bill_payment'))->contains(function (array $index): bool {
            return ($index['columns'] ?? []) === ['bill_id'];
        });

        if (! $hasBillIndex) {
            Schema::table('bill_payment', function (Blueprint $table) {
                $table->index('bill_id');
            });
        }
    }

    public function down(): void
    {
        $hasUnique = collect(Schema::getIndexes('bill_payment'))->contains(function (array $index): bool {
            return ($index['unique'] ?? false)
                && ! ($index['primary'] ?? false)
                && ($index['columns'] ?? []) === ['bill_id'];
        });

        if ($hasUnique) {
            return;
        }

        Schema::table('bill_payment', function (Blueprint $table) {
            $table->unique('bill_id');
        });
    }
};
