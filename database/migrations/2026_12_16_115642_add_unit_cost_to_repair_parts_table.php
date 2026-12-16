<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_parts', function (Blueprint $table) {
            $table->decimal('unit_cost', 10, 2)->default(0)->after('unit_price');
        });

        // Backfill unit_cost from the spare part's current cost where possible.
        DB::statement('UPDATE repair_parts SET unit_cost = (SELECT unit_cost FROM spare_parts WHERE spare_parts.id = repair_parts.spare_part_id) WHERE EXISTS (SELECT 1 FROM spare_parts WHERE spare_parts.id = repair_parts.spare_part_id)');
    }

    public function down(): void
    {
        Schema::table('repair_parts', function (Blueprint $table) {
            $table->dropColumn('unit_cost');
        });
    }
};
