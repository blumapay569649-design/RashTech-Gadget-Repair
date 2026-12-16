<?php

namespace Tests\Unit;

use App\Support\Sms;
use Tests\TestCase;

class SmsTest extends TestCase
{
    public function test_returns_false_when_disabled(): void
    {
        config(['services.sms.enabled' => false]);
        $this->assertFalse(Sms::send('09171234567', 'hello'));
    }

    public function test_returns_false_for_empty_recipient(): void
    {
        config(['services.sms.enabled' => true, 'services.sms.endpoint' => 'https://example.com', 'services.sms.key' => 'k']);
        $this->assertFalse(Sms::send(null, 'hello'));
    }
}
