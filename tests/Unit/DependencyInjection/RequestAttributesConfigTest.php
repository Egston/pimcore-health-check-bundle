<?php

declare(strict_types=1);

namespace Egston\PimcoreHealthCheckBundle\Tests\Unit\DependencyInjection;

use Egston\PimcoreHealthCheckBundle\DependencyInjection\Configuration;
use Egston\PimcoreHealthCheckBundle\DependencyInjection\EgstonPimcoreHealthCheckExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class RequestAttributesConfigTest extends TestCase
{
    /**
     * An endpoint that sets `request_attributes` reaches the check service with exactly
     * those attributes, so the configured flag is what the sub-request carries at run time.
     */
    public function testConfiguredAttributesReachTheCheckDefinition(): void
    {
        $container = new ContainerBuilder();
        (new EgstonPimcoreHealthCheckExtension())->load([[
            'graphql_internal' => [
                'enabled' => true,
                'endpoints' => [[
                    'name' => 'probe',
                    'path' => '/safe',
                    'request_attributes' => ['_example_bypass' => true, 'Mixed-Case' => 'x'],
                ]],
            ],
        ]], $container);

        $definition = $container->getDefinition('egston_pimcore_health_check.graphql_internal.probe');

        self::assertSame(
            ['_example_bypass' => true, 'Mixed-Case' => 'x'],
            $definition->getArgument('$requestAttributes')
        );
    }

    /**
     * An endpoint that omits `request_attributes` reaches the check service with an empty
     * map, so existing configurations keep behaving as before.
     */
    public function testOmittedAttributesDefaultToAnEmptyMap(): void
    {
        $container = new ContainerBuilder();
        (new EgstonPimcoreHealthCheckExtension())->load([[
            'graphql_internal' => [
                'enabled' => true,
                'endpoints' => [['name' => 'probe', 'path' => '/safe']],
            ],
        ]], $container);

        $definition = $container->getDefinition('egston_pimcore_health_check.graphql_internal.probe');

        self::assertSame([], $definition->getArgument('$requestAttributes'));
    }

    /**
     * Attribute names keep their dashes, because the configuration tree does not rewrite
     * keys, and the host application looks the attribute up by its exact name.
     */
    public function testAttributeNamesAreNotNormalized(): void
    {
        $processed = (new Processor())->processConfiguration(new Configuration(), [[
            'graphql_internal' => [
                'endpoints' => [[
                    'name' => 'probe',
                    'path' => '/safe',
                    'request_attributes' => ['x-flag' => true],
                ]],
            ],
        ]]);

        self::assertSame(
            ['x-flag' => true],
            $processed['graphql_internal']['endpoints'][0]['request_attributes']
        );
    }
}
