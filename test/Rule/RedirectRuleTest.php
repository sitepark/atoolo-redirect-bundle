<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Test\Rule;

use Atoolo\Redirect\Rule\RedirectRule;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RedirectRule::class)]
class RedirectRuleTest extends TestCase
{
    public function testNormalizesSource(): void
    {
        $rule = new RedirectRule('Kurz/', 'exact', '/a', 'alias');
        $this->assertSame('/kurz', $rule->source);
        $this->assertTrue($rule->isAlias());
    }

    public function testStatus(): void
    {
        $rule = new RedirectRule('/a', 'exact', '/b', '308');
        $this->assertSame(308, $rule->status);
        $this->assertFalse($rule->isAlias());
    }

    public function testUnknownStatus(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new RedirectRule('/a', 'exact', '/b', 200);
    }

    public function testUnknownType(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new RedirectRule('/a', 'regex', '/b', 301);
    }

    public function testEmptyTarget(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new RedirectRule('/a', 'exact', '', 301);
    }

    public function testPrefixOfRoot(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new RedirectRule('/', 'prefix', '/b', 301);
    }
}
