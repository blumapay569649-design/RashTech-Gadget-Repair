<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\RawMessage;

/**
 * Sends mail through the Gmail API with a refresh token.
 * It uses HTTPS (port 443), so it works on Render Free where SMTP ports are blocked.
 */
class GmailApiTransport implements TransportInterface
{
    public function __construct(
        private string $clientId,
        private string $clientSecret,
        private string $refreshToken,
    ) {}

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        if ($envelope === null) {
            $envelope = $message instanceof Message ? Envelope::create($message) : null;
        }

        if ($envelope === null) {
            throw new TransportException('The Gmail API transport needs an email message.');
        }

        $sentMessage = new SentMessage($message, $envelope);

        $tokenResponse = Http::asForm()
            ->acceptJson()
            ->timeout(20)
            ->post('https://oauth2.googleapis.com/token', [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $this->refreshToken,
                'grant_type' => 'refresh_token',
            ]);

        $accessToken = $tokenResponse->json('access_token');

        if ($tokenResponse->failed() || ! is_string($accessToken) || $accessToken === '') {
            $reason = $tokenResponse->json('error_description')
                ?? $tokenResponse->json('error')
                ?? 'HTTP '.$tokenResponse->status();

            throw new TransportException('Gmail API token request failed: '.$reason);
        }

        $raw = rtrim(strtr(base64_encode($message->toString()), '+/', '-_'), '=');

        $sendResponse = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(30)
            ->post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', [
                'raw' => $raw,
            ]);

        if ($sendResponse->failed()) {
            $reason = $sendResponse->json('error.message')
                ?? $sendResponse->json('error')
                ?? 'HTTP '.$sendResponse->status();

            throw new TransportException('Gmail API send failed: '.$reason);
        }

        $id = $sendResponse->json('id');

        if (is_string($id) && $id !== '') {
            $sentMessage->setMessageId($id);
        }

        return $sentMessage;
    }

    public function __toString(): string
    {
        return 'gmail-api';
    }
}
