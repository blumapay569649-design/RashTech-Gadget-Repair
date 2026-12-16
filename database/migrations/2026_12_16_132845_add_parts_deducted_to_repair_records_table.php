<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_records', function (Blueprint $table) {
            $table->boolean('parts_deducted')->default(false)->after('labor_cost');
        });
    }

    public function down(): void
    {
        Schema::table('repair_records', function (Blueprint $table) {
            $table->dropColumn('parts_deducted');
        });
    }
};
