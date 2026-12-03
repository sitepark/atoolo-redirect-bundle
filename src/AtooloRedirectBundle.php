<?php

declare(strict_types=1);

namespace Atoolo\Redirect;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * @codeCoverageIgnore
 */
class AtooloRedirectBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
            ->scalarNode('cache_dir')
            ->defaultValue('%kernel.project_dir%/var/redirects')
            ->end()
            ->end();
    }

    /**
     * @param array{cache_dir: string} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()
            ->set('atoolo_redirect.cache_dir', $config['cache_dir']);
        $container->import(__DIR__ . '/../config/services.yaml');
    }
}
