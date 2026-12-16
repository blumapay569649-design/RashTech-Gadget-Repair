<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\RepairPart;
use App\Models\RepairRecord;
use App\Models\SparePart;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ProfitCalculationTest extends TestCase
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

    public function test_profit_subtracts_parts_and_labor_cost(): void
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
            'date_received' => now(),
            'estimated_completion' => now()->addDays(3)->toDateString(),
            'total_amount' => 1000,
            'labor_cost' => 200,
        ]);
        $part = SparePart::create([
            'ref_code' => 'P-'.uniqid(), 'branch_id' => $branch->id,
            'part_name' => 'Test Part', 'category' => 'Display',
            'unit_cost' => 50, 'selling_price' => 100, 'stock_quantity' => 5, 'low_stock_level' => 1,
        ]);
        RepairPart::create([
            'repair_record_id' => $repair->id,
            'spare_part_id' => $part->id,
            'quantity' => 2,
            'unit_price' => 100,
            'unit_cost' => 50,
            'subtotal' => 200,
        ]);

        $repair->refresh();
        // parts cost = 50*2 = 100; labor = 200; profit = 1000 - 100 - 200 = 700
        $this->assertEquals(100.0, (float) $repair->parts_cost);
        $this->assertEquals(700.0, (float) $repair->profit);
    }

    public function test_owner_can_set_labor_cost(): void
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
            'status' => 'received',
            'payment_status' => 'unpaid',
            'date_received' => now(),
            'estimated_completion' => now()->addDays(3)->toDateString(),
            'total_amount' => 500,
        ]);

        $this->actingAs($owner)
            ->put(route('repairs.labor', $repair), ['labor_cost' => 120])
            ->assertRedirect();

        $this->assertEquals(120.0, (float) $repair->fresh()->labor_cost);
    }

    public function test_repair_detail_shows_profit(): void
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
            'status' => 'received',
            'payment_status' => 'unpaid',
            'date_received' => now(),
            'estimated_completion' => now()->addDays(3)->toDateString(),
            'total_amount' => 500,
            'labor_cost' => 50,
        ]);

        $this->actingAs($owner)
            ->get(route('repairs.show', $repair))
            ->assertOk()
            ->assertSee('Profit');
    }

    public function test_set_labor_cost_rejects_negative(): void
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
            'status' => 'received',
            'payment_status' => 'unpaid',
            'date_received' => now(),
            'estimated_completion' => now()->addDays(3)->toDateString(),
            'total_amount' => 500,
        ]);

        $this->actingAs($owner)
            ->put(route('repairs.labor', $repair), ['labor_cost' => -5])
            ->assertSessionHasErrors('labor_cost');
    }

    public function test_customer_cannot_set_labor_cost(): void
    {
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $customerUser = User::create([
            'last_name' => 'Customer', 'first_name' => 'Test',
            'username' => 'cust-'.uniqid(), 'email' => 'cust-'.uniqid().'@example.com',
            'password' => 'Password123!', 'role' => 'customer', 'status' => 'active',
        ]);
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
            'date_received' => now(),
            'estimated_completion' => now()->addDays(3)->toDateString(),
            'total_amount' => 500,
        ]);

        $this->actingAs($customerUser)
            ->put(route('repairs.labor', $repair), ['labor_cost' => 10])
            ->assertForbidden();
    }

    public function test_reports_page_loads_for_owner(): void
    {
        $owner = $this->makeOwner();

        $this->actingAs($owner)
            ->get(route('reports.index'))
            ->assertOk();
    }

    public function test_report_profit_reflects_paid_repair(): void
    {
        $owner = $this->makeOwner();
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $customer = Customer::create([
            'last_name' => 'Customer', 'first_name' => 'Test',
            'contact_number' => '09123456789', 'email' => 'cust-'.uniqid().'@example.com',
        ]);
        $gadget = \App\Models\Gadget::create([
            'customer_id' => $customer->id, 'type' => 'Phone', 'brand' => 'Apple', 'model' => 'iPhone 11',
        ]);
        $service = \App\Models\RepairService::create([
            'service_name' => 'Screen repair', 'gadget_type' => 'Phone',
            'base_price' => 800, 'warranty_days' => 30, 'is_active' => true,
        ]);
        $repair = RepairRecord::create([
            'repair_no' => 'R-'.uniqid(),
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'user_id' => $owner->id,
            'status' => 'completed',
            'payment_status' => 'unpaid',
            'date_received' => now(),
            'estimated_completion' => now()->addDays(3)->toDateString(),
            'date_completed' => now(),
            'total_amount' => 1000,
            'labor_cost' => 100,
        ]);
        \App\Models\RepairItem::create([
            'repair_record_id' => $repair->id,
            'gadget_id' => $gadget->id,
            'repair_service_id' => $service->id,
            'reported_problem' => 'Cracked screen',
            'service_fee' => 800,
            'warranty_days' => 30,
        ]);
        $part = SparePart::create([
            'ref_code' => 'P-'.uniqid(), 'branch_id' => $branch->id,
            'part_name' => 'LCD', 'category' => 'Display',
            'unit_cost' => 50, 'selling_price' => 100, 'stock_quantity' => 5, 'low_stock_level' => 1,
        ]);
        RepairPart::create([
            'repair_record_id' => $repair->id,
            'spare_part_id' => $part->id,
            'quantity' => 2,
            'unit_price' => 100,
            'unit_cost' => 50,
            'subtotal' => 200,
        ]);

        $this->actingAs($owner)
            ->post(route('payments.store'), [
                'repair_id' => $repair->id,
                'payment_method' => 'cash',
                'cash_received' => 1000,
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Profit');
    }
}
