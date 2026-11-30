<?php

declare(strict_types=1);

namespace Egston\PimcoreHealthCheckBundle\Tests\Unit\Health;

use Egston\PimcoreHealthCheckBundle\Health\GraphQlSubRequestCheck;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class GraphQlSubRequestCheckRequestAttributesTest extends TestCase
{
    /**
     * Each configured request attribute is present, with its configured value and type, on
     * the request that the kernel receives, so the host application can read a flag that
     * the operator configured for the probe.
     */
    public function testConfiguredAttributesAreSetOnTheDispatchedRequest(): void
    {
        $attributes = $this->captureDispatchedAttributes([
            'flag_on' => true,
            'flag_off' => false,
            'label' => 'probe',
            'limit' => 5,
        ]);

        self::assertTrue($attributes['flag_on'] ?? null);
        self::assertFalse($attributes['flag_off'] ?? null);
        self::assertSame('probe', $attributes['label'] ?? null);
        self::assertSame(5, $attributes['limit'] ?? null);
    }

    /**
     * Without configured request attributes, the dispatched request carries none, so an
     * installation that does not use the option behaves exactly as before.
     */
    public function testNoAttributesAreSetByDefault(): void
    {
        self::assertSame([], $this->captureDispatchedAttributes(null));
    }

    /**
     * @param array<string, scalar>|null $requestAttributes Null leaves the constructor default.
     *
     * @return array<string, mixed>
     */
    private function captureDispatchedAttributes(?array $requestAttributes): array
    {
        $captured = null;
        $kernel = $this->createMock(HttpKernelInterface::class);
        $kernel->method('handle')->willReturnCallback(
            function (Request $request) use (&$captured): Response {
                $captured = $request->attributes->all();

                return new Response('{"data":{"__typename":"Query"}}', 200);
            }
        );

        $arguments = [
            'kernel' => $kernel,
            'logger' => $this->createMock(LoggerInterface::class),
            'name' => 'test',
            'path' => '/safe',
            'query' => '{ __typename }',
            'timeout' => 3.0,
            'assertions' => [],
        ];
        if ($requestAttributes !== null) {
            $arguments['requestAttributes'] = $requestAttributes;
        }

        (new GraphQlSubRequestCheck(...$arguments))->assert();

        self::assertIsArray($captured, 'Kernel mock must have captured the request attributes.');

        return $captured;
    }
}
