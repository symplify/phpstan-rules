<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\Rector\NoCallArgsChangeWithoutFirstClassCallableGuardRule;

use Iterator;
use Override;
use PhpParser\Node;
use PHPStan\Collectors\Collector;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symplify\PHPStanRules\Collector\Rector\CallArgsChangeCollector;
use Symplify\PHPStanRules\Collector\Rector\FirstClassCallableGuardCollector;
use Symplify\PHPStanRules\Rules\Rector\NoCallArgsChangeWithoutFirstClassCallableGuardRule;

final class NoCallArgsChangeWithoutFirstClassCallableGuardRuleTest extends RuleTestCase
{
    /**
     * @param array<int, array<string|int>> $expectedErrorsWithLines
     */
    #[DataProvider('provideData')]
    public function testRule(string $filePath, array $expectedErrorsWithLines): void
    {
        $this->analyse([$filePath], $expectedErrorsWithLines);
    }

    /**
     * @return Iterator<array<array<int, mixed>, mixed>>
     */
    public static function provideData(): Iterator
    {
        yield [__DIR__ . '/Fixture/ChangeArgsWithoutGuard.php', [[
            NoCallArgsChangeWithoutFirstClassCallableGuardRule::ERROR_MESSAGE, 14,
        ]]];

        yield [__DIR__ . '/Fixture/SkipChangeArgsWithGuard.php', []];
        yield [__DIR__ . '/Fixture/SkipNonRectorClass.php', []];
        yield [__DIR__ . '/Fixture/SkipAttributeArgs.php', []];
        yield [__DIR__ . '/Fixture/SkipNewArgs.php', []];
        yield [__DIR__ . '/Fixture/SkipFirstClassCallableCreation.php', []];
    }

    /**
     * @return string[]
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/config/configured_rule.neon'];
    }

    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(NoCallArgsChangeWithoutFirstClassCallableGuardRule::class);
    }

    /**
     * @return list<Collector<Node, mixed>>
     */
    #[Override]
    protected function getCollectors(): array
    {
        return [
            self::getContainer()->getByType(CallArgsChangeCollector::class),
            self::getContainer()->getByType(FirstClassCallableGuardCollector::class),
        ];
    }
}
