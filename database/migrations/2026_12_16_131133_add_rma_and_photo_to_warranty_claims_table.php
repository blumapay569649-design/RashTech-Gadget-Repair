<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warranty_claims', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('issue');
            $table->string('rma_no')->nullable()->after('photo_path');
            $table->foreignId('supplier_id')->nullable()->after('rma_no')->constrained()->nullOnDelete();
            $table->string('rma_status', 20)->default('none')->after('supplier_id'); // none | requested | shipped | received | closed
        });
    }

    public function down(): void
    {
        Schema::table('warranty_claims', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropColumn(['photo_path', 'rma_no', 'supplier_id', 'rma_status']);
        });
    }
};
