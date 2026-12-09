<?php

namespace App\Mail\Transport;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;

/**
 * Sends email via a Google Apps Script Web App (HTTPS port 443).
 *
 * This bypasses Railway's outbound SMTP block on ports 587 / 465 by
 * forwarding the message over a plain HTTPS POST request to the
 * configured Apps Script deployment URL.
 *
 * Required env variable:
 *   GMAIL_WEBHOOK_URL  – the /exec URL of the deployed Apps Script web app
 */
class GoogleAppsScriptTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $webhookUrl,
        private readonly string $fromName = 'Foodora Market',
        private readonly int $timeout = 15,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = $message->getOriginalMessage();

        if (!$email instanceof Email) {
            throw new TransportException(
                'GoogleAppsScriptTransport only supports standard Email messages.'
            );
        }

        if (trim($this->webhookUrl) === '') {
            throw new TransportException(
                'GMAIL_WEBHOOK_URL is not configured. Set it in the environment variables.'
            );
        }

        $recipients = $email->getTo();

        if (empty($recipients)) {
            throw new TransportException('No recipient specified for OTP email.');
        }

        $htmlContent = $this->bodyToString($email->getHtmlBody());

        if ($htmlContent === null || $htmlContent === '') {
            throw new TransportException('OTP email has no HTML content.');
        }

        $payload = [
            'to'       => $recipients[0]->getAddress(),
            'subject'  => $email->getSubject() ?? '',
            'html'     => $htmlContent,
            'fromName' => $this->fromName,
        ];

        try {
            $response = Http::timeout($this->timeout)
                ->post($this->webhookUrl, $payload);
        } catch (ConnectionException $e) {
            throw new TransportException(
                'Could not reach the Gmail webhook: ' . $e->getMessage(),
                0,
                $e
            );
        }

        if (!$response->successful()) {
            throw new TransportException(
                sprintf(
                    'Gmail webhook returned HTTP %d: %s',
                    $response->status(),
                    mb_substr(trim((string) $response->body()), 0, 300)
                )
            );
        }
    }

    public function __toString(): string
    {
        return 'google-apps-script';
    }

    /** @param resource|string|null $body */
    private function bodyToString(mixed $body): ?string
    {
        if (is_resource($body)) {
            $content = stream_get_contents($body);
            return $content === false ? null : $content;
        }

        return $body;
    }
}
