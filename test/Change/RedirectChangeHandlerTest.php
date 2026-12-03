<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Test\Change;

use Atoolo\Redirect\Cache\RedirectCacheBuilder;
use Atoolo\Redirect\Change\RedirectChangeHandler;
use Atoolo\Resource\Change\ResourceChange;
use Atoolo\Resource\Change\ResourceChanges;
use Atoolo\Resource\ResourceChannel;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(RedirectChangeHandler::class)]
class RedirectChangeHandlerTest extends TestCase
{
    /**
     * @return array<string, array{ResourceChange, bool}>
     */
    public static function changeProvider(): array
    {
        return [
            'config' => [new ResourceChange('1', '/redirects/a.php', 'CONFIG'), true],
            'config microsite' => [
                new ResourceChange('1', '/microsite/x/redirects/a.php', 'CONFIG'),
                true,
            ],
            'config below redirects' => [new ResourceChange('1', '/redirects/ms/a.php', 'CONFIG'), false],
            'config, no php' => [new ResourceChange('1', '/redirects/a.txt', 'CONFIG'), false],
            'config elsewhere' => [new ResourceChange('1', '/genai/a.php', 'CONFIG'), false],
            'object at that path' => [new ResourceChange('1', '/redirects/a.php', 'OBJECT'), false],
            'untyped, config dir' => [new ResourceChange('1', '/configs/redirects/a.php'), true],
            'untyped, microsite' => [
                new ResourceChange('1', '/configs/microsite/x/redirects/a.php'),
                true,
            ],
            'untyped, resource' => [new ResourceChange('1', '/redirects/a.php'), false],
            'untyped, other config' => [new ResourceChange('1', '/configs/genai/a.php'), false],
        ];
    }

    #[DataProvider('changeProvider')]
    public function testHandle(ResourceChange $change, bool $builds): void
    {
        $channel = ResourceChannel::create([]);
        $builder = $this->createMock(RedirectCacheBuilder::class);
        $builder->expects($builds ? $this->once() : $this->never())
            ->method('buildChannel')
            ->with($channel)
            ->willReturn(1);

        (new RedirectChangeHandler($builder, $channel))
            ->handle(new ResourceChanges([$change]));
    }

    public function testRemovedIdsOnlyBuildNothing(): void
    {
        $builder = $this->createMock(RedirectCacheBuilder::class);
        $builder->expects($this->never())->method('buildChannel');

        (new RedirectChangeHandler($builder, ResourceChannel::create([])))
            ->handle(new ResourceChanges([], ['1']));
    }
}
