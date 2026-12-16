<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ERD: REPAIR_SERVICE
        Schema::create('repair_services', function (Blueprint $table) {
            $table->id();
            $table->string('service_name');
            $table->string('gadget_type', 50)->nullable();
            $table->string('description')->nullable();
            $table->decimal('base_price', 10, 2)->default(0);
            $table->unsignedInteger('warranty_days')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Price per brand/model for a service
        Schema::create('service_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_service_id')->constrained()->cascadeOnDelete();
            $table->string('brand', 80);
            $table->string('model', 80);
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('warranty_days')->nullable();
            $table->timestamps();
            $table->unique(['repair_service_id', 'brand', 'model']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_prices');
        Schema::dropIfExists('repair_services');
    }
};
