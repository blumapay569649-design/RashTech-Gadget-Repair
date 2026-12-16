<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ERD: SUPPLIER
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('supplier_name');
            $table->string('contact_person');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('messenger')->nullable();
            $table->string('location', 80);
            $table->string('status', 20)->default('active'); // active | inactive
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        // ERD: SPARE_PART
        Schema::create('spare_parts', function (Blueprint $table) {
            $table->id();
            $table->string('ref_code', 20)->unique();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('part_name');
            $table->string('category', 50);
            $table->string('compatible_brand', 80)->nullable();
            $table->string('compatible_model', 80)->nullable();
            $table->decimal('unit_cost', 10, 2)->default(0);
            $table->decimal('selling_price', 10, 2)->default(0);
            $table->integer('stock_quantity')->default(0);
            $table->integer('low_stock_level')->default(3);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spare_parts');
        Schema::dropIfExists('suppliers');
    }
};
