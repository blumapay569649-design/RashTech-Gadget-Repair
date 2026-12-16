<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CustomerPasswordSetupControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_customer_can_set_a_password_with_the_invitation_link(): void
    {
        $customer = $this->createCustomer();
        $token = Password::broker()->createToken($customer);

        $this->get(route('password.setup', ['token' => $token, 'email' => $customer->email]))
            ->assertOk()
            ->assertViewIs('auth.setup-password')
            ->assertViewHas('email', $customer->email);

        $this->post(route('password.setup.store'), [
            'email' => $customer->email,
            'token' => $token,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('ok', 'Password set. You can now log in.');

        $customer->refresh();
        $this->assertSame(true, Hash::check('NewPassword123', $customer->password));
        $this->assertSame(false, $customer->must_change_password);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $customer->email]);
        $this->assertSame(false, Password::broker()->tokenExists($customer, $token));
    }

    public function test_invalid_customer_setup_link_redirects_to_password_recovery(): void
    {
        $customer = $this->createCustomer();

        $this->get(route('password.setup', ['token' => 'invalid-token', 'email' => $customer->email]))
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors(['email']);
    }

    private function createCustomer(): User
    {
        return User::create([
            'last_name' => 'Reyes',
            'first_name' => 'Ana',
            'username' => 'ana-reyes',
            'email' => 'ana@example.com',
            'password' => 'RandomPassword123',
            'role' => 'customer',
            'status' => 'active',
        ]);
    }
}
