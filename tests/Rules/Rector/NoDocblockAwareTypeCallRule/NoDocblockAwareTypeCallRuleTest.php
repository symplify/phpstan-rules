<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\Rector\NoDocblockAwareTypeCallRule;

use Iterator;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symplify\PHPStanRules\Rules\Rector\NoDocblockAwareTypeCallRule;

final class NoDocblockAwareTypeCallRuleTest extends RuleTestCase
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
        yield [__DIR__ . '/Fixture/DocblockAwareTypeCall.php', [
            [sprintf(NoDocblockAwareTypeCallRule::ERROR_MESSAGE, 'getType'), 17],
            [sprintf(NoDocblockAwareTypeCallRule::ERROR_MESSAGE, 'isNullableType'), 18],
            [sprintf(NoDocblockAwareTypeCallRule::ERROR_MESSAGE, 'getType'), 19],
        ]];

        yield [__DIR__ . '/Fixture/SkipSafeArgs.php', []];
        yield [__DIR__ . '/Fixture/SkipTestCase.php', []];
    }

    protected function getRule(): Rule
    {
        return new NoDocblockAwareTypeCallRule();
    }
}
