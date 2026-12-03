<?php

declare(strict_types=1);

namespace Atoolo\Redirect;

use Atoolo\Deployment\Service\ContextAwareDeploymentExecutable;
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
            ->integerNode('keep_versions_seconds')
            ->defaultValue(3600)
            ->end()
            ->end();
    }

    /**
     * @param array{cache_dir: string, keep_versions_seconds: int} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()
            ->set('atoolo_redirect.cache_dir', $config['cache_dir'])
            ->set('atoolo_redirect.keep_versions_seconds', $config['keep_versions_seconds']);
        $container->import(__DIR__ . '/../config/services.yaml');
        if (interface_exists(ContextAwareDeploymentExecutable::class)) {
            $container->import(__DIR__ . '/../config/deployment.yaml');
        }
    }
}
