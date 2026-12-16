<?php

namespace Tests\Feature\Http\Controllers;

use App\Mail\CustomerPasswordSetup;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_owner_creating_a_customer_sends_password_setup_instructions(): void
    {
        $owner = $this->createUser('owner', 'owner@example.com');
        Mail::fake();

        $response = $this->actingAs($owner)->post(route('customers.store'), [
            'last_name' => 'Reyes',
            'first_name' => 'Ana',
            'contact_number' => '09123456789',
            'email' => 'ana@example.com',
        ]);

        $response->assertRedirect(route('customers.index', ['c' => 1]))
            ->assertSessionHas('ok', 'Reyes, Ana added. Password setup instructions sent to ana@example.com.');

        $customerAccount = User::where('email', 'ana@example.com')->firstOrFail();
        $this->assertDatabaseHas('customers', [
            'user_id' => $customerAccount->id,
            'email' => 'ana@example.com',
        ]);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'ana@example.com']);

        Mail::assertSent(CustomerPasswordSetup::class, function (CustomerPasswordSetup $mail): bool {
            return $mail->hasTo('ana@example.com')
                && $mail->hasSubject('Set up your RashTech customer account')
                && $mail->firstName === 'Ana'
                && str_contains($mail->setupUrl, '/set-password/');
        });
    }

    public function test_customer_cannot_create_another_customer_account(): void
    {
        $customer = $this->createUser('customer', 'customer@example.com');
        Mail::fake();

        $this->actingAs($customer)
            ->post(route('customers.store'), [])
            ->assertForbidden();

        Mail::assertNotSent(CustomerPasswordSetup::class);
    }

    public function test_unauthenticated_customer_creation_redirects_to_login(): void
    {
        Mail::fake();

        $this->post(route('customers.store'), [])
            ->assertRedirect(route('login'));

        Mail::assertNotSent(CustomerPasswordSetup::class);
    }

    private function createUser(string $role, string $email): User
    {
        return User::create([
            'last_name' => 'Test',
            'first_name' => 'User',
            'username' => str_replace('@', '-', $email),
            'email' => $email,
            'password' => 'ExistingPassword123',
            'role' => $role,
            'status' => 'active',
        ]);
    }
}
