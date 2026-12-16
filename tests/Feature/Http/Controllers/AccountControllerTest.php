<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AccountControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeOwner(): User
    {
        return User::create([
            'last_name' => 'Owner',
            'first_name' => 'Test',
            'username' => 'owner-'.uniqid(),
            'email' => 'owner-'.uniqid().'@example.com',
            'password' => 'Password123!',
            'role' => 'owner',
            'status' => 'active',
        ]);
    }

    private function makeBranch(): Branch
    {
        return Branch::create([
            'name' => 'Branch '.uniqid(),
            'address' => 'Test Address',
            'is_active' => true,
        ]);
    }

    private function makeEmployee(Branch $branch): User
    {
        return User::create([
            'last_name' => 'Employee',
            'first_name' => 'Test',
            'username' => 'employee-'.uniqid(),
            'email' => 'employee-'.uniqid().'@example.com',
            'password' => 'Password123!',
            'role' => 'employee',
            'branch_id' => $branch->id,
            'status' => 'active',
        ]);
    }

    public function test_owner_can_create_employee_account(): void
    {
        $owner = $this->makeOwner();
        $branch = $this->makeBranch();
        Mail::fake();

        $response = $this->actingAs($owner)->post(route('accounts.store'), [
            'last_name' => 'Dela Cruz',
            'first_name' => 'Juan',
            'email' => 'juan@example.com',
            'phone' => '09123456789',
            'branch_id' => $branch->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'last_name' => 'Dela Cruz',
            'first_name' => 'Juan',
            'email' => 'juan@example.com',
            'phone' => '09123456789',
            'role' => 'employee',
            'branch_id' => $branch->id,
            'status' => 'active',
        ]);
    }

    public function test_create_employee_requires_fields(): void
    {
        $owner = $this->makeOwner();

        $response = $this->actingAs($owner)->post(route('accounts.store'), []);

        $response->assertSessionHasErrors(['last_name', 'first_name', 'email', 'branch_id']);
    }

    public function test_owner_can_edit_employee_account(): void
    {
        $owner = $this->makeOwner();
        $branch = $this->makeBranch();
        $employee = $this->makeEmployee($branch);
        $newBranch = $this->makeBranch();

        $response = $this->actingAs($owner)->put(route('accounts.update', $employee), [
            'last_name' => 'Santos',
            'first_name' => 'Maria',
            'email' => 'maria@example.com',
            'phone' => '09987654321',
            'branch_id' => $newBranch->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'last_name' => 'Santos',
            'first_name' => 'Maria',
            'email' => 'maria@example.com',
            'phone' => '09987654321',
            'branch_id' => $newBranch->id,
        ]);
    }

    public function test_edit_employee_validates_input(): void
    {
        $owner = $this->makeOwner();
        $branch = $this->makeBranch();
        $employee = $this->makeEmployee($branch);

        $response = $this->actingAs($owner)->put(route('accounts.update', $employee), [
            'last_name' => '',
            'first_name' => '',
            'email' => 'not-an-email',
            'branch_id' => 999999,
        ]);

        $response->assertSessionHasErrors(['last_name', 'first_name', 'email', 'branch_id']);
    }

    public function test_employee_cannot_create_or_edit_accounts(): void
    {
        $branch = $this->makeBranch();
        $employee = $this->makeEmployee($branch);
        $target = $this->makeEmployee($branch);

        $this->actingAs($employee)
            ->post(route('accounts.store'), [
                'last_name' => 'X',
                'first_name' => 'Y',
                'email' => 'xy@example.com',
                'branch_id' => $branch->id,
            ])
            ->assertForbidden();

        $this->actingAs($employee)
            ->put(route('accounts.update', $target), [
                'last_name' => 'X',
                'first_name' => 'Y',
                'email' => 'xy@example.com',
                'branch_id' => $branch->id,
            ])
            ->assertForbidden();
    }

    public function test_guest_cannot_create_or_edit_accounts(): void
    {
        $branch = $this->makeBranch();
        $target = $this->makeEmployee($branch);

        $this->post(route('accounts.store'), [])->assertRedirect(route('login'));
        $this->put(route('accounts.update', $target), [])->assertRedirect(route('login'));
    }

    public function test_create_employee_rejects_duplicate_email(): void
    {
        $owner = $this->makeOwner();
        $branch = $this->makeBranch();
        $this->makeEmployee($branch);

        $response = $this->actingAs($owner)->post(route('accounts.store'), [
            'last_name' => 'Dela Cruz',
            'first_name' => 'Juan',
            'email' => $this->existingEmployeeEmail($branch),
            'branch_id' => $branch->id,
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    public function test_edit_employee_rejects_duplicate_email(): void
    {
        $owner = $this->makeOwner();
        $branch = $this->makeBranch();
        $first = $this->makeEmployee($branch);
        $second = $this->makeEmployee($branch);

        $response = $this->actingAs($owner)->put(route('accounts.update', $second), [
            'last_name' => $second->last_name,
            'first_name' => $second->first_name,
            'email' => $first->email,
            'branch_id' => $branch->id,
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    private function existingEmployeeEmail(Branch $branch): string
    {
        return $branch->employees()->firstOrFail()->email;
    }
}
