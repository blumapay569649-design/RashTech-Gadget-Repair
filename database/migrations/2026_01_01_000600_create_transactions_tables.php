<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ERD: TRANSACTION
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_no', 30)->unique();
            $table->string('receipt_no', 30)->unique();
            $table->foreignId('repair_record_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained(); // recorded by
            $table->decimal('amount', 10, 2);
            $table->string('payment_method', 10); // cash | gcash
            $table->decimal('cash_received', 10, 2)->nullable();
            $table->decimal('change_amount', 10, 2)->nullable();
            $table->string('gcash_reference', 30)->nullable();
            $table->dateTime('payment_date');
            $table->timestamps();
            $table->index(['branch_id', 'payment_date']);
        });

        // GCash reference numbers sent by customers from the portal
        Schema::create('payment_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained();
            $table->string('reference_no', 30);
            $table->decimal('amount', 10, 2);
            $table->string('status', 20)->default('pending'); // pending | verified | rejected
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_references');
        Schema::dropIfExists('transactions');
    }
};
