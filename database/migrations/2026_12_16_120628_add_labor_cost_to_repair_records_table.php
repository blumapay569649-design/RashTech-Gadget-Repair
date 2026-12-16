<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_records', function (Blueprint $table) {
            $table->decimal('labor_cost', 10, 2)->default(0)->after('total_amount');
        });
    }

    public function down(): void
    {
        Schema::table('repair_records', function (Blueprint $table) {
            $table->dropColumn('labor_cost');
        });
    }
};
