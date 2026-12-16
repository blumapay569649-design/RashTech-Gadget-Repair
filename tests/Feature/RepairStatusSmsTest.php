<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\RepairRecord;
use App\Models\User;
use App\Support\Sms;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RepairStatusSmsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_advance_calls_sms_when_enabled(): void
    {
        config(['services.sms.enabled' => true, 'services.sms.key' => 'test-key']);

        $called = false;
        Sms::fake(function ($to, $message) use (&$called) {
            $called = true;

            return true;
        });

        $owner = User::create([
            'last_name' => 'Owner', 'first_name' => 'Test', 'username' => 'owner-'.uniqid(),
            'email' => 'owner-'.uniqid().'@example.com', 'password' => 'Password123!', 'role' => 'owner', 'status' => 'active',
        ]);
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'Test Address', 'is_active' => true]);
        $customer = Customer::create([
            'last_name' => 'Customer', 'first_name' => 'Test', 'contact_number' => '09123456789',
            'email' => 'customer-'.uniqid().'@example.com',
        ]);
        $repair = RepairRecord::create([
            'repair_no' => 'R-TEST-'.uniqid(), 'customer_id' => $customer->id, 'branch_id' => $branch->id,
            'status' => 'received', 'payment_status' => 'unpaid', 'date_received' => now(),
            'estimated_completion' => now()->addDays(3)->toDateString(), 'total_amount' => 100,
        ]);

        $this->actingAs($owner)->post(route('repairs.advance', $repair))->assertRedirect();
        $this->assertTrue($called);

        Sms::resetFake();
    }

    public function test_advance_does_not_call_sms_when_disabled(): void
    {
        config(['services.sms.enabled' => false]);

        $called = false;
        Sms::fake(function ($to, $message) use (&$called) {
            $called = true;

            return true;
        });

        $owner = User::create([
            'last_name' => 'Owner', 'first_name' => 'Test', 'username' => 'owner-'.uniqid(),
            'email' => 'owner-'.uniqid().'@example.com', 'password' => 'Password123!', 'role' => 'owner', 'status' => 'active',
        ]);
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'Test Address', 'is_active' => true]);
        $customer = Customer::create([
            'last_name' => 'Customer', 'first_name' => 'Test', 'contact_number' => '09123456789',
            'email' => 'customer-'.uniqid().'@example.com',
        ]);
        $repair = RepairRecord::create([
            'repair_no' => 'R-TEST-'.uniqid(), 'customer_id' => $customer->id, 'branch_id' => $branch->id,
            'status' => 'received', 'payment_status' => 'unpaid', 'date_received' => now(),
            'estimated_completion' => now()->addDays(3)->toDateString(), 'total_amount' => 100,
        ]);

        $this->actingAs($owner)->post(route('repairs.advance', $repair))->assertRedirect();
        $this->assertFalse($called);

        Sms::resetFake();
    }

    public function test_advance_succeeds_even_if_sms_fails(): void
    {
        config(['services.sms.enabled' => true, 'services.sms.key' => 'test-key']);

        Sms::fake(function ($to, $message) {
            return false;
        });

        $owner = User::create([
            'last_name' => 'Owner', 'first_name' => 'Test', 'username' => 'owner-'.uniqid(),
            'email' => 'owner-'.uniqid().'@example.com', 'password' => 'Password123!', 'role' => 'owner', 'status' => 'active',
        ]);
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'Test Address', 'is_active' => true]);
        $customer = Customer::create([
            'last_name' => 'Customer', 'first_name' => 'Test', 'contact_number' => '09123456789',
            'email' => 'customer-'.uniqid().'@example.com',
        ]);
        $repair = RepairRecord::create([
            'repair_no' => 'R-TEST-'.uniqid(), 'customer_id' => $customer->id, 'branch_id' => $branch->id,
            'status' => 'received', 'payment_status' => 'unpaid', 'date_received' => now(),
            'estimated_completion' => now()->addDays(3)->toDateString(), 'total_amount' => 100,
        ]);

        $this->actingAs($owner)->post(route('repairs.advance', $repair))->assertRedirect();
        $this->assertSame('in_repair', $repair->fresh()->status);

        Sms::resetFake();
    }
}
