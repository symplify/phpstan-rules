<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\NoAdjacentCodeCoverageIgnoreRule;

use Iterator;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symplify\PHPStanRules\Rules\NoAdjacentCodeCoverageIgnoreRule;

final class NoAdjacentCodeCoverageIgnoreRuleTest extends RuleTestCase
{
    /**
     * @param array<int, array<string|int>> $expectedErrorMessagesWithLines
     */
    #[DataProvider('provideData')]
    public function testRule(string $filePath, array $expectedErrorMessagesWithLines): void
    {
        $this->analyse([$filePath], $expectedErrorMessagesWithLines);
    }

    /**
     * @return Iterator<mixed>
     */
    public static function provideData(): Iterator
    {
        yield [__DIR__ . '/Fixture/AdjacentEndStart.php', [[NoAdjacentCodeCoverageIgnoreRule::ERROR_MESSAGE, 11]]];
        yield [__DIR__ . '/Fixture/OrphanEnd.php', [[NoAdjacentCodeCoverageIgnoreRule::ORPHAN_END_ERROR_MESSAGE, 11]]];
        yield [__DIR__ . '/Fixture/SkipCodeBetween.php', []];
    }

    /**
     * @return array<int, string>
     */
    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/config/configured_rule.neon'];
    }

    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(NoAdjacentCodeCoverageIgnoreRule::class);
    }
}
