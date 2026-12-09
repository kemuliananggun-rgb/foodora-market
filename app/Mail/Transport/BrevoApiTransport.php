<?php

namespace App\Mail\Transport;

use Illuminate\Http\Client\ConnectionException;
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
        private readonly ?string $senderEmail = null,
        private readonly ?string $senderName = null,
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
            throw new TransportException(
                'BREVO_API_KEY is not configured. Set BREVO_API_KEY in the environment variables.'
            );
        }

        $sender = $this->resolveSender($email);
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

        try {
            $response = Http::acceptJson()
                ->withHeaders(['api-key' => trim($this->apiKey)])
                ->timeout(max(1, $this->timeout))
                ->post('https://api.brevo.com/v3/smtp/email', $payload);
        } catch (ConnectionException $exception) {
            throw new TransportException(
                sprintf(
                    'Could not reach the Brevo API: %s',
                    $exception->getMessage()
                ),
                0,
                $exception
            );
        }

        if (!$response->successful()) {
            throw new TransportException(
                sprintf(
                    'Brevo API rejected the OTP email request (HTTP %d): %s',
                    $response->status(),
                    $this->describeErrorResponse($response)
                )
            );
        }
    }

    public function __toString(): string
    {
        return 'brevo-api';
    }

    /**
     * Resolve the sender address. When BREVO_SENDER_EMAIL is configured,
     * it takes precedence so the sender always matches the address
     * verified in the Brevo account.
     */
    private function resolveSender(Email $email): ?Address
    {
        if ($this->senderEmail !== null && trim($this->senderEmail) !== '') {
            return new Address(
                trim($this->senderEmail),
                $this->senderName ?? ''
            );
        }

        return $email->getFrom()[0] ?? null;
    }

    /**
     * Extract the human readable reason from a Brevo error response.
     */
    private function describeErrorResponse($response): string
    {
        $body = $response->json();

        if (is_array($body)) {
            $message = $body['message'] ?? null;

            if (is_string($message) && trim($message) !== '') {
                $reason = $message;

                if (!empty($body['code']) && is_string($body['code'])) {
                    $reason .= sprintf(' [code: %s]', $body['code']);
                }

                return $reason;
            }
        }

        $raw = trim((string) $response->body());

        return $raw === '' ? 'no response body from Brevo' : mb_substr($raw, 0, 500);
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
