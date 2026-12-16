<?php

namespace Tests\Feature\Mail;

use App\Mail\Transport\GmailApiTransport;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class GmailApiTransportTest extends TestCase
{
    public function test_it_sends_mail_through_the_gmail_api(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token']),
            'gmail.googleapis.com/gmail/v1/users/me/messages/send' => Http::response(['id' => 'abc123']),
        ]);

        $transport = new GmailApiTransport('client-id', 'client-secret', 'refresh-token');
        $email = (new Email())
            ->from('RashTech <rashtech.notifications@gmail.com>')
            ->to('customer@example.com')
            ->subject('Set up your RashTech customer account')
            ->text('Set your password: https://example.test/set-password/token');

        $sent = $transport->send($email);

        $this->assertSame('abc123', $sent?->getMessageId());

        Http::assertSent(function ($request): bool {
            if ($request->url() !== 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send') {
                return false;
            }

            $raw = base64_decode(strtr($request['raw'], '-_', '+/'));

            return str_contains($raw, 'customer@example.com')
                && str_contains($raw, 'https://example.test/set-password/token');
        });
    }

    public function test_mail_manager_builds_the_gmail_api_mailer(): void
    {
        config()->set('mail.default', 'gmail-api');
        config()->set('mail.mailers.gmail-api', [
            'transport' => 'gmail-api',
            'client_id' => 'client-id',
            'client_secret' => 'client-secret',
            'refresh_token' => 'refresh-token',
        ]);
        config()->set('mail.from', ['address' => 'rashtech.notifications@gmail.com', 'name' => 'RashTech']);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token']),
            'gmail.googleapis.com/gmail/v1/users/me/messages/send' => Http::response(['id' => 'xyz789']),
        ]);

        Mail::raw('Hello from the test', function ($message): void {
            $message->to('customer@example.com')->subject('Test');
        });

        Http::assertSent(fn ($request): bool => $request->url() === 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send');
    }
}
