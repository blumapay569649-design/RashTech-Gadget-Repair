<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\RepairRecord;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarrantyClaim;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LateRepairTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeOwner(): User
    {
        return User::create([
            'last_name' => 'Owner', 'first_name' => 'Test',
            'username' => 'owner-'.uniqid(), 'email' => 'owner-'.uniqid().'@example.com',
            'password' => 'Password123!', 'role' => 'owner', 'status' => 'active',
        ]);
    }

    public function test_repair_is_late_when_past_promised_date(): void
    {
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $customer = Customer::create([
            'last_name' => 'Customer', 'first_name' => 'Test',
            'contact_number' => '09123456789', 'email' => 'cust-'.uniqid().'@example.com',
        ]);
        $repair = RepairRecord::create([
            'repair_no' => 'R-'.uniqid(),
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'status' => 'received',
            'payment_status' => 'unpaid',
            'date_received' => now()->subDays(5),
            'estimated_completion' => now()->subDays(1)->toDateString(),
            'total_amount' => 100,
        ]);

        $this->assertTrue($repair->is_late);
    }

    public function test_completed_repair_is_not_late(): void
    {
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $customer = Customer::create([
            'last_name' => 'Customer', 'first_name' => 'Test',
            'contact_number' => '09123456789', 'email' => 'cust-'.uniqid().'@example.com',
        ]);
        $repair = RepairRecord::create([
            'repair_no' => 'R-'.uniqid(),
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'date_received' => now()->subDays(5),
            'estimated_completion' => now()->subDays(1)->toDateString(),
            'total_amount' => 100,
        ]);

        $this->assertFalse($repair->is_late);
    }

    public function test_owner_dashboard_loads_with_late_repairs(): void
    {
        $owner = $this->makeOwner();
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $customer = Customer::create([
            'last_name' => 'Customer', 'first_name' => 'Test',
            'contact_number' => '09123456789', 'email' => 'cust-'.uniqid().'@example.com',
        ]);
        RepairRecord::create([
            'repair_no' => 'R-'.uniqid(),
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'status' => 'received',
            'payment_status' => 'unpaid',
            'date_received' => now()->subDays(5),
            'estimated_completion' => now()->subDays(1)->toDateString(),
            'total_amount' => 100,
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_owner_dashboard_renders_supplier_for_pending_claim(): void
    {
        $owner = $this->makeOwner();
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $customer = Customer::create([
            'last_name' => 'Customer', 'first_name' => 'Test',
            'contact_number' => '09123456789', 'email' => 'cust-'.uniqid().'@example.com',
        ]);
        $repair = RepairRecord::create([
            'repair_no' => 'R-'.uniqid(),
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'date_received' => now(),
            'total_amount' => 100,
        ]);
        $supplier = Supplier::create([
            'supplier_name' => 'Test Supplier',
            'contact_person' => 'Test Contact',
            'phone' => '09123456789',
            'location' => 'Davao City',
        ]);
        WarrantyClaim::create([
            'claim_no' => 'C-'.uniqid(),
            'repair_record_id' => $repair->id,
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'issue' => 'Test issue',
            'supplier_id' => $supplier->id,
            'rma_status' => 'requested',
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard', ['rq' => 'claims']))
            ->assertOk()
            ->assertSee($supplier->supplier_name);
    }

    public function test_repairs_late_filter(): void
    {
        $owner = $this->makeOwner();
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $customer = Customer::create([
            'last_name' => 'Customer', 'first_name' => 'Test',
            'contact_number' => '09123456789', 'email' => 'cust-'.uniqid().'@example.com',
        ]);
        $late = RepairRecord::create([
            'repair_no' => 'LATE-'.uniqid(),
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'status' => 'received',
            'payment_status' => 'unpaid',
            'date_received' => now()->subDays(5),
            'estimated_completion' => now()->subDays(1)->toDateString(),
            'total_amount' => 100,
        ]);

        $this->actingAs($owner)
            ->get(route('repairs.index', ['late' => 1]))
            ->assertOk()
            ->assertSee($late->repair_no);
    }
}
