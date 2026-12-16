<?php

namespace Tests\Feature\Mail;

use App\Mail\CustomerPasswordSetup;
use Tests\TestCase;

class CustomerPasswordSetupTest extends TestCase
{
    public function test_password_setup_email_contains_the_customer_link(): void
    {
        $setupUrl = 'https://rashtech.example.test/set-password/token?email=ana%40example.com';
        $mail = new CustomerPasswordSetup('Ana', $setupUrl);

        $mail->assertSeeInHtml('Hello Ana');
        $mail->assertSeeInHtml($setupUrl);
        $mail->assertSeeInText($setupUrl);
    }
}
