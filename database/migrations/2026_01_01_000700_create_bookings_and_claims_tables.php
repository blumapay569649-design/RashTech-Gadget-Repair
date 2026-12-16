<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_no', 20)->unique();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->string('gadget_type', 50);
            $table->string('brand', 80);
            $table->string('model', 80);
            $table->string('problem');
            $table->text('description')->nullable();
            $table->date('preferred_date');
            $table->string('time_slot', 20); // Morning | Afternoon
            $table->string('status', 20)->default('pending'); // pending | confirmed | declined | cancelled | converted
            $table->foreignId('handled_by')->nullable()->constrained('users');
            $table->string('decline_reason')->nullable();
            $table->foreignId('repair_record_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('warranty_claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_no', 20)->unique();
            $table->foreignId('repair_record_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->text('issue');
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->foreignId('handled_by')->nullable()->constrained('users');
            $table->string('decision_note')->nullable();
            $table->foreignId('new_repair_record_id')->nullable()->constrained('repair_records')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_claims');
        Schema::dropIfExists('bookings');
    }
};
