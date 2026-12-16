<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_services', function (Blueprint $table) {
            $table->boolean('is_builtin')->default(false)->after('is_active');
        });

        // Mark the existing Diagnosis service so it keeps its base price behavior after a rename.
        DB::table('repair_services')->whereRaw('LOWER(service_name) = ?', ['diagnosis'])->update(['is_builtin' => true]);
    }

    public function down(): void
    {
        Schema::table('repair_services', function (Blueprint $table) {
            $table->dropColumn('is_builtin');
        });
    }
};
