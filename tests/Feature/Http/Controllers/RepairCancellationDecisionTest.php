<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\RepairCancellation;
use App\Models\RepairPart;
use App\Models\RepairRecord;
use App\Models\SparePart;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RepairCancellationDecisionTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeOwner(): User
    {
        return User::create([
            'last_name' => 'Owner',
            'first_name' => 'Test',
            'username' => 'owner-test',
            'email' => 'owner-test@example.com',
            'password' => 'Password123!',
            'role' => 'owner',
            'status' => 'active',
        ]);
    }

    private function makeEmployee(Branch $branch): User
    {
        return User::create([
            'last_name' => 'Employee',
            'first_name' => 'Test',
            'username' => 'employee-test',
            'email' => 'employee-test@example.com',
            'password' => 'Password123!',
            'role' => 'employee',
            'branch_id' => $branch->id,
            'status' => 'active',
        ]);
    }

    private function makeData(): array
    {
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'Test Address', 'is_active' => true]);
        $customer = Customer::create([
            'last_name' => 'Customer',
            'first_name' => 'Test',
            'contact_number' => '09123456789',
            'email' => 'customer-'.uniqid().'@example.com',
        ]);
        $repair = RepairRecord::create([
            'repair_no' => 'R-TEST-'.uniqid(),
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'user_id' => null,
            'created_by' => null,
            'status' => 'received',
            'payment_status' => 'unpaid',
            'parts_deducted' => true,
            'date_received' => now(),
            'estimated_completion' => now()->addDays(3)->toDateString(),
            'total_amount' => 100,
        ]);
        $part = SparePart::create([
            'ref_code' => 'P-'.uniqid(),
            'branch_id' => $branch->id,
            'part_name' => 'Test Part',
            'category' => 'Display',
            'unit_cost' => 10,
            'selling_price' => 20,
            'stock_quantity' => 5,
            'low_stock_level' => 1,
        ]);
        RepairPart::create([
            'repair_record_id' => $repair->id,
            'spare_part_id' => $part->id,
            'quantity' => 2,
            'unit_price' => 20,
            'subtotal' => 40,
            'added_by' => null,
        ]);
        $cancellation = RepairCancellation::create([
            'repair_record_id' => $repair->id,
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'reason' => 'Test cancel',
            'status' => 'pending',
        ]);

        return compact('branch', 'customer', 'repair', 'part', 'cancellation');
    }

    public function test_owner_approve_removes_repair_and_returns_parts_to_stock(): void
    {
        $owner = $this->makeOwner();
        $data = $this->makeData();

        $response = $this->actingAs($owner)->post(route('requests.cancellations.approve', $data['cancellation']), [
            'decision_note' => 'Approved note',
        ]);

        $response->assertRedirect();
        $this->assertSoftDeleted('repair_records', ['id' => $data['repair']->id]);
        $this->assertDatabaseHas('repair_cancellations', [
            'id' => $data['cancellation']->id,
            'status' => 'approved',
            'decision_note' => 'Approved note',
            'handled_by' => $owner->id,
        ]);
        $this->assertSame(7, $data['part']->fresh()->stock_quantity);
    }

    public function test_owner_decline_keeps_repair_active(): void
    {
        $owner = $this->makeOwner();
        $data = $this->makeData();

        $response = $this->actingAs($owner)->post(route('requests.cancellations.decline', $data['cancellation']), [
            'decision_note' => 'Declined note',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('repair_records', ['id' => $data['repair']->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('repair_cancellations', [
            'id' => $data['cancellation']->id,
            'status' => 'declined',
            'decision_note' => 'Declined note',
            'handled_by' => $owner->id,
        ]);
    }

    public function test_employee_cannot_approve_or_decline(): void
    {
        $data = $this->makeData();
        $employee = $this->makeEmployee($data['branch']);

        $this->actingAs($employee)
            ->post(route('requests.cancellations.approve', $data['cancellation']))
            ->assertForbidden();

        $this->actingAs($employee)
            ->post(route('requests.cancellations.decline', $data['cancellation']))
            ->assertForbidden();
    }

    public function test_second_decision_on_same_request_fails(): void
    {
        $owner = $this->makeOwner();
        $data = $this->makeData();

        $this->actingAs($owner)->post(route('requests.cancellations.approve', $data['cancellation']))->assertRedirect();

        $this->actingAs($owner)
            ->post(route('requests.cancellations.approve', $data['cancellation']))
            ->assertStatus(422);

        $data2 = $this->makeData();
        // create a second cancellation to test decline then approve
        $this->actingAs($owner)->post(route('requests.cancellations.decline', $data2['cancellation']))->assertRedirect();

        $this->actingAs($owner)
            ->post(route('requests.cancellations.decline', $data2['cancellation']))
            ->assertStatus(422);
    }
}
