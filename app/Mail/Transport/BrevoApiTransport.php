<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

class BrevoApiTransport implements TransportInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $endpoint = 'https://api.brevo.com/v3/smtp/email',
        private readonly ?string $defaultSenderEmail = null,
        private readonly ?string $defaultSenderName = null,
    ) {}

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        if (trim($this->apiKey) === '') {
            throw new TransportException('Brevo API key belum dikonfigurasi (BREVO_API_KEY).');
        }

        if (!$message instanceof Email) {
            throw new TransportException('Brevo API transport hanya mendukung pesan Email.');
        }

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'accept' => 'application/json',
            'content-type' => 'application/json',
        ])
            ->timeout(20)
            ->post($this->endpoint, $this->buildPayload($message));

        if (!$response->successful()) {
            throw new TransportException(
                'Brevo API gagal mengirim email: HTTP ' . $response->status() . ' ' . $response->body()
            );
        }

        $sent = new SentMessage($message, $envelope ?? Envelope::create($message));
        $messageId = $response->json('messageId');

        if (is_string($messageId) && $messageId !== '') {
            $sent->setMessageId($messageId);
        }

        return $sent;
    }

    public function __toString(): string
    {
        return 'brevo://api';
    }

    /**
     * @return array<string, mixed>
     */
    public function buildPayload(Email $email): array
    {
        $sender = $this->resolveSender($email);

        $to = $this->formatAddresses($email->getTo());
        if ($to === []) {
            throw new TransportException('Email tujuan kosong.');
        }

        $payload = [
            'sender' => $sender,
            'to' => $to,
            'subject' => (string) ($email->getSubject() ?? ''),
        ];

        $html = $this->normalizeBody($email->getHtmlBody());
        $text = $this->normalizeBody($email->getTextBody());

        if ($html !== null && $html !== '') {
            $payload['htmlContent'] = $html;
        }

        if ($text !== null && $text !== '') {
            $payload['textContent'] = $text;
        }

        if (!isset($payload['htmlContent']) && !isset($payload['textContent'])) {
            $payload['textContent'] = '';
        }

        $cc = $this->formatAddresses($email->getCc());
        if ($cc !== []) {
            $payload['cc'] = $cc;
        }

        $bcc = $this->formatAddresses($email->getBcc());
        if ($bcc !== []) {
            $payload['bcc'] = $bcc;
        }

        $replyTo = $this->formatAddresses($email->getReplyTo());
        if ($replyTo !== []) {
            $payload['replyTo'] = $replyTo;
        }

        $attachments = [];
        foreach ($email->getAttachments() as $attachment) {
            $attachments[] = [
                'content' => base64_encode($attachment->getBody()),
                'name' => $attachment->getFilename() ?: 'attachment',
            ];
        }

        if ($attachments !== []) {
            $payload['attachment'] = $attachments;
        }

        return $payload;
    }

    /**
     * @return array{email:string, name?:string}
     */
    private function resolveSender(Email $email): array
    {
        $from = $email->getFrom()[0] ?? null;
        $address = $this->defaultSenderEmail ?: $from?->getAddress();
        $name = $this->defaultSenderName ?: $from?->getName();

        if (!is_string($address) || trim($address) === '') {
            throw new TransportException('Alamat pengirim email belum dikonfigurasi (MAIL_FROM_ADDRESS).');
        }

        $sender = ['email' => $address];
        if (is_string($name) && trim($name) !== '') {
            $sender['name'] = $name;
        }

        return $sender;
    }

    /**
     * @param  Address[]  $addresses
     * @return array<int, array{email:string, name?:string}>
     */
    private function formatAddresses(array $addresses): array
    {
        return array_values(array_map(function (Address $address) {
            $item = ['email' => $address->getAddress()];
            $name = $address->getName();

            if ($name !== '') {
                $item['name'] = $name;
            }

            return $item;
        }, $addresses));
    }

    private function normalizeBody(mixed $body): ?string
    {
        if (is_string($body)) {
            return $body;
        }

        if (is_resource($body)) {
            $contents = stream_get_contents($body);

            return is_string($contents) ? $contents : null;
        }

        return null;
    }
}
