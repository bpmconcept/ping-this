<?php

namespace PingThis\Ping;

use DateMalformedStringException;
use DateTimeImmutable;
use Symfony\Component\BrowserKit\Response;

class RdapDomainExpirationPing extends WebScraperPing
{
    public function __construct(
        int $frequency,
        private readonly string $domain,
        string $server = 'https://rdap.identitydigital.services/rdap',
        private readonly string $threshold = '+7 days',
    ) {
        parent::__construct(
            $frequency,
            'GET',
            rtrim($server, '/') . '/domain/' . rawurlencode($domain),
            $this->checkDate(...),
            server: ['HTTP_ACCEPT' => 'application/rdap+json'],
        );
    }

    public function getName(): string
    {
        return sprintf('RDAP domain expiration date of %s', $this->domain);
    }

    private function checkDate(Response $response, mixed $content, ?string &$error): bool
    {
        if ($response->getStatusCode() !== 200) {
            $error = sprintf('Unexpected status code %d from RDAP', $response->getStatusCode());
            return false;
        }

        $rdap = json_decode($response->getContent());
        if (!$rdap instanceof \stdClass) {
            $error = 'Invalid JSON received from RDAP';
            return false;
        }

        $events = $rdap->events ?? [];
        if (!is_array($events)) {
            $error = 'Invalid events in RDAP response';
            return false;
        }

        foreach ($events as $event) {
            if (($event->eventAction ?? null) !== 'expiration' || !isset($event->eventDate)) {
                continue;
            }

            $expiration = $this->parseExpiration($event->eventDate);
            if ($expiration === null) {
                $error = 'Invalid expiration date in RDAP response';
                return false;
            }

            if ($expiration < new DateTimeImmutable($this->threshold)) {
                $error = sprintf('Domain expires on %s', $expiration->format('Y-m-d H:i:s'));
                return false;
            }

            return true;
        }

        $error = 'Expiration date not found in RDAP response';
        return false;
    }

    private function parseExpiration(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/iD', $value)) {
            return null;
        }

        try {
            $date = new DateTimeImmutable($value);
        } catch (DateMalformedStringException) {
            return null;
        }

        return DateTimeImmutable::getLastErrors() === false ? $date : null;
    }
}
