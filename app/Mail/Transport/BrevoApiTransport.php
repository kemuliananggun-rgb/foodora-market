<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class BrevoApiTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiKey,
        private readonly int $timeout = 10,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = $message->getOriginalMessage();

        if (!$email instanceof Email) {
            throw new TransportException('Brevo OTP transport only supports standard email messages.');
        }

        if (trim($this->apiKey) === '') {
            throw new TransportException('Brevo API key is not configured.');
        }

        $sender = $email->getFrom()[0] ?? null;
        $recipients = $email->getTo();
        $htmlContent = $this->bodyToString($email->getHtmlBody());

        if (!$sender || !$recipients || $htmlContent === null || $htmlContent === '') {
            throw new TransportException('Brevo OTP email is missing a sender, recipient, or HTML content.');
        }

        $payload = [
            'sender' => $this->formatAddress($sender),
            'to' => array_map(
                fn (Address $address) => $this->formatAddress($address),
                $recipients
            ),
            'subject' => $email->getSubject() ?? '',
            'htmlContent' => $htmlContent,
        ];

        $textContent = $this->bodyToString($email->getTextBody());

        if ($textContent !== null && $textContent !== '') {
            $payload['textContent'] = $textContent;
        }

        $response = Http::acceptJson()
            ->withHeaders(['api-key' => trim($this->apiKey)])
            ->timeout(max(1, $this->timeout))
            ->post('https://api.brevo.com/v3/smtp/email', $payload);

        if (!$response->successful()) {
            throw new TransportException(
                sprintf('Brevo API rejected the OTP email request (HTTP %d).', $response->status())
            );
        }
    }

    public function __toString(): string
    {
        return 'brevo-api';
    }

    private function formatAddress(Address $address): array
    {
        $formatted = ['email' => $address->getAddress()];

        if ($address->getName() !== '') {
            $formatted['name'] = $address->getName();
        }

        return $formatted;
    }

    /**
     * @param resource|string|null $body
     */
    private function bodyToString($body): ?string
    {
        if (is_resource($body)) {
            $content = stream_get_contents($body);

            return $content === false ? null : $content;
        }

        return $body;
    }
}
