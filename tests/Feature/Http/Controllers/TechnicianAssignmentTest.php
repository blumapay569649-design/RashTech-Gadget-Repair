<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\RepairRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TechnicianAssignmentTest extends TestCase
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

    private function makeEmployee(Branch $branch): User
    {
        return User::create([
            'last_name' => 'Employee', 'first_name' => 'Test',
            'username' => 'emp-'.uniqid(), 'email' => 'emp-'.uniqid().'@example.com',
            'password' => 'Password123!', 'role' => 'employee',
            'branch_id' => $branch->id, 'status' => 'active',
        ]);
    }

    private function makeRepair(Branch $branch, ?User $tech = null): RepairRecord
    {
        $customer = Customer::create([
            'last_name' => 'Customer', 'first_name' => 'Test',
            'contact_number' => '09123456789', 'email' => 'cust-'.uniqid().'@example.com',
        ]);

        return RepairRecord::create([
            'repair_no' => 'R-'.uniqid(),
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'user_id' => $tech?->id,
            'created_by' => null,
            'status' => 'received',
            'payment_status' => 'unpaid',
            'date_received' => now(),
            'estimated_completion' => now()->addDays(3)->toDateString(),
            'total_amount' => 100,
        ]);
    }

    public function test_owner_can_assign_technician(): void
    {
        $owner = $this->makeOwner();
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $tech = $this->makeEmployee($branch);
        $repair = $this->makeRepair($branch);

        $this->actingAs($owner)
            ->post(route('repairs.assign', $repair), ['user_id' => $tech->id])
            ->assertRedirect();

        $this->assertSame($tech->id, $repair->fresh()->user_id);
    }

    public function test_employee_cannot_assign_from_other_branch(): void
    {
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $otherBranch = Branch::create(['name' => 'Other '.uniqid(), 'address' => 'B', 'is_active' => true]);
        $tech = $this->makeEmployee($otherBranch);
        $employee = $this->makeEmployee($branch);
        $repair = $this->makeRepair($branch);

        $this->actingAs($employee)
            ->post(route('repairs.assign', $repair), ['user_id' => $tech->id])
            ->assertForbidden();
    }

    public function test_assign_requires_user_id(): void
    {
        $owner = $this->makeOwner();
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $repair = $this->makeRepair($branch);

        $this->actingAs($owner)
            ->post(route('repairs.assign', $repair), ['user_id' => ''])
            ->assertSessionHasErrors('user_id');
    }

    public function test_assign_rejects_non_employee(): void
    {
        $owner = $this->makeOwner();
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $repair = $this->makeRepair($branch);

        $this->actingAs($owner)
            ->post(route('repairs.assign', $repair), ['user_id' => $owner->id])
            ->assertSessionHasErrors('user_id');
    }

    public function test_customer_cannot_assign_technician(): void
    {
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $customer = User::create([
            'last_name' => 'Customer', 'first_name' => 'Test',
            'username' => 'cust-'.uniqid(), 'email' => 'cust-'.uniqid().'@example.com',
            'password' => 'Password123!', 'role' => 'customer', 'status' => 'active',
        ]);
        $repair = $this->makeRepair($branch);

        $this->actingAs($customer)
            ->post(route('repairs.assign', $repair), ['user_id' => 1])
            ->assertForbidden();
    }

    public function test_owner_can_view_workload(): void
    {
        $owner = $this->makeOwner();
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $tech = $this->makeEmployee($branch);

        $this->actingAs($owner)
            ->get(route('repairs.workload'))
            ->assertOk()
            ->assertSee($tech->full_name);
    }

    public function test_customer_cannot_view_workload(): void
    {
        $customer = User::create([
            'last_name' => 'Customer', 'first_name' => 'Test',
            'username' => 'cust-'.uniqid(), 'email' => 'cust-'.uniqid().'@example.com',
            'password' => 'Password123!', 'role' => 'customer', 'status' => 'active',
        ]);

        $this->actingAs($customer)
            ->get(route('repairs.workload'))
            ->assertForbidden();
    }

    public function test_workload_shows_active_count(): void
    {
        $owner = $this->makeOwner();
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'A', 'is_active' => true]);
        $tech = $this->makeEmployee($branch);
        $this->makeRepair($branch, $tech);

        $this->actingAs($owner)
            ->get(route('repairs.workload'))
            ->assertOk()
            ->assertSee('1');
    }
}
