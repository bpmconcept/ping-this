<?php

use PingThis\Ping\RdapDomainExpirationPing;
use Symfony\Component\BrowserKit\Response;
use Symfony\Component\DomCrawler\Crawler;

class RdapDomainExpirationPingTest extends \PHPUnit\Framework\TestCase
{
    public function testRdapResponses(): void
    {
        $ping = $this->getMockBuilder(RdapDomainExpirationPing::class)
            ->setConstructorArgs([3 * 86400, 'tbp.immo'])
            ->onlyMethods(['doRequest'])
            ->getMock();

        $tomorrow = new DateTimeImmutable('+1 day', new DateTimeZone('UTC'));
        $cases = [
            [503, '', 'Unexpected status code 503 from RDAP'],
            [200, '{', 'Invalid JSON received from RDAP'],
            [200, '{"events":{}}', 'Invalid events in RDAP response'],
            [200, '{"events":[{"eventAction":"registration"}]}', 'Expiration date not found in RDAP response'],
            [200, '{"events":[{"eventAction":"expiration","eventDate":"+10 years"}]}', 'Invalid expiration date in RDAP response'],
            [200, '{"events":[{"eventAction":"expiration","eventDate":"2099-02-31T00:00:00Z"}]}', 'Invalid expiration date in RDAP response'],
            [200, '{"events":[{"eventAction":"expiration","eventDate":"2020-01-01T00:00:00Z"}]}', 'Domain expires on 2020-01-01 00:00:00'],
            [
                200,
                sprintf('{"events":[{"eventAction":"expiration","eventDate":"%s"}]}', $tomorrow->format(DATE_ATOM)),
                sprintf('Domain expires on %s', $tomorrow->format('Y-m-d H:i:s')),
            ],
            [200, '{"events":[{"eventAction":"registration"},{"eventAction":"expiration","eventDate":"2099-01-01T00:00:00.123+01:00"}]}', null],
        ];

        $this->assertSame('GET', (new ReflectionProperty($ping, 'method'))->getValue($ping));
        $this->assertSame(
            'https://rdap.identitydigital.services/rdap/domain/tbp.immo',
            (new ReflectionProperty($ping, 'uri'))->getValue($ping),
        );

        $responses = [];
        foreach ($cases as [$status, $body]) {
            $responses[] = [new Crawler(), new Response($body, $status, ['content-type' => 'application/rdap+json'])];
        }
        $ping->expects($this->exactly(count($cases)))
            ->method('doRequest')
            ->willReturnOnConsecutiveCalls(...$responses);

        foreach ($cases as [, , $error]) {
            $this->assertSame($error === null, $ping->ping());
            $this->assertSame($error, $ping->getLastError());
        }
    }

    public function testCustomRdapServer(): void
    {
        $ping = new RdapDomainExpirationPing(86400, 'example.com', 'https://rdap.example.com/rdap/');

        $this->assertSame(
            'https://rdap.example.com/rdap/domain/example.com',
            (new ReflectionProperty($ping, 'uri'))->getValue($ping),
        );
    }
}
