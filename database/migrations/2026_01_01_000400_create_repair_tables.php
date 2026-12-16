<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ERD: REPAIR_RECORD
        Schema::create('repair_records', function (Blueprint $table) {
            $table->id();
            $table->string('repair_no', 20)->unique();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained(); // technician (ERD "handles")
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->string('status', 20)->default('received'); // received | in_repair | completed
            $table->string('payment_status', 20)->default('unpaid'); // unpaid | paid
            $table->dateTime('date_received');
            $table->date('estimated_completion')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->foreignId('started_by')->nullable()->constrained('users');
            $table->foreignId('completed_by')->nullable()->constrained('users');
            $table->dateTime('date_completed')->nullable();
            $table->dateTime('released_at')->nullable();
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->date('warranty_until')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['branch_id', 'status', 'payment_status']);
        });

        // One repair can hold several gadgets
        Schema::create('repair_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gadget_id')->constrained();
            $table->foreignId('repair_service_id')->constrained();
            $table->text('reported_problem');
            $table->decimal('service_fee', 10, 2)->default(0);
            $table->unsignedInteger('warranty_days')->default(0);
            $table->timestamps();
        });

        // Spare parts used in a repair
        Schema::create('repair_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('spare_part_id')->constrained();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->foreignId('added_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_parts');
        Schema::dropIfExists('repair_items');
        Schema::dropIfExists('repair_records');
    }
};
