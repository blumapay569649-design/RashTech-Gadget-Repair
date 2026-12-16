<?php

namespace Tests\Feature\Http\Controllers;

use App\Mail\RepairStatusUpdated;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\RepairRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RepairStatusEmailTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeOwner(): User
    {
        return User::create([
            'last_name' => 'Owner',
            'first_name' => 'Test',
            'username' => 'owner-test-'.uniqid(),
            'email' => 'owner-'.uniqid().'@example.com',
            'password' => 'Password123!',
            'role' => 'owner',
            'status' => 'active',
        ]);
    }

    private function makeRepair(string $status = 'received'): RepairRecord
    {
        $branch = Branch::create(['name' => 'Main '.uniqid(), 'address' => 'Test Address', 'is_active' => true]);
        $customer = Customer::create([
            'last_name' => 'Customer',
            'first_name' => 'Test',
            'contact_number' => '09123456789',
            'email' => 'customer-'.uniqid().'@example.com',
        ]);

        return RepairRecord::create([
            'repair_no' => 'R-TEST-'.uniqid(),
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'user_id' => null,
            'created_by' => null,
            'status' => $status,
            'payment_status' => 'unpaid',
            'date_received' => now(),
            'estimated_completion' => now()->addDays(3)->toDateString(),
            'total_amount' => 100,
        ]);
    }

    public function test_advance_to_in_repair_queues_status_email(): void
    {
        Mail::fake();
        $owner = $this->makeOwner();
        $repair = $this->makeRepair('received');

        $response = $this->actingAs($owner)->post(route('repairs.advance', $repair));

        $response->assertRedirect();
        $this->assertSame('in_repair', $repair->fresh()->status);

        Mail::assertQueued(RepairStatusUpdated::class, function ($mail) use ($repair) {
            return $mail->repairNo === $repair->repair_no
                && $mail->status === 'In repair'
                && $mail->hasTo($repair->customer->email);
        });
    }

    public function test_advance_to_completed_queues_status_email(): void
    {
        Mail::fake();
        $owner = $this->makeOwner();
        $repair = $this->makeRepair('in_repair');

        $response = $this->actingAs($owner)->post(route('repairs.advance', $repair));

        $response->assertRedirect();
        $this->assertSame('completed', $repair->fresh()->status);

        Mail::assertQueued(RepairStatusUpdated::class, function ($mail) use ($repair) {
            return $mail->repairNo === $repair->repair_no
                && $mail->status === 'Completed'
                && $mail->hasTo($repair->customer->email);
        });
    }
}
