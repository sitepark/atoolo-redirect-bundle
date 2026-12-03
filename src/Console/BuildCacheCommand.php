<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Console;

use Atoolo\Redirect\Cache\RedirectCacheBuilder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
    name: 'redirect:cache:build',
    description: 'Builds the compiled redirect cache of the channels',
)]
final class BuildCacheCommand extends Command
{
    public function __construct(
        private readonly RedirectCacheBuilder $builder,
        #[Autowire(param: 'atoolo_resource.resource_root')]
        private readonly string $currentRoot = '',
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'root',
            'r',
            InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
            'Resource root to build (repeatable); default: all known roots',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $explicit = array_values(array_filter(
            (array) $input->getOption('root'),
            is_string(...),
        ));
        $status = Command::SUCCESS;
        foreach ($this->builder->roots($explicit, $this->currentRoot) as $root) {
            try {
                $count = $this->builder->buildRoot($root);
                $output->writeln("$root: $count caches built");
            } catch (\Throwable $t) {
                $output->writeln("<error>$root: {$t->getMessage()}</error>");
                $status = Command::FAILURE;
            }
        }
        return $status;
    }
}
