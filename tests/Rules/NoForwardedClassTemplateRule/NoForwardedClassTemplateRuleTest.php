<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule;

use Iterator;
use Override;
use PhpParser\Node;
use PHPStan\Collectors\Collector;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symplify\PHPStanRules\Collector\ForwardedClassTemplateCollector;
use Symplify\PHPStanRules\Collector\ParentClassTemplateTypesCollector;
use Symplify\PHPStanRules\Rules\NoForwardedClassTemplateRule;
use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\Asset;
use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\ElementProvider;
use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\ElementQuery;

final class NoForwardedClassTemplateRuleTest extends RuleTestCase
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
     * @return Iterator<array<array<int, mixed>, mixed>>
     */
    public static function provideData(): Iterator
    {
        yield [
            __DIR__ . '/Fixture/ForwardedToExtends.php',
            [[
                sprintf(NoForwardedClassTemplateRule::ERROR_MESSAGE, 'TElement', ElementQuery::class, Asset::class, 'extends'),
                15,
            ]],
        ];

        yield [
            __DIR__ . '/Fixture/ForwardedToImplements.php',
            [[
                sprintf(NoForwardedClassTemplateRule::ERROR_MESSAGE, 'TElement', ElementProvider::class, Asset::class, 'implements'),
                14,
            ]],
        ];

        yield [
            __DIR__ . '/Fixture/SameTypeInChildClass.php',
            [[
                sprintf(NoForwardedClassTemplateRule::ERROR_MESSAGE, 'TElement', ElementQuery::class, Asset::class, 'extends'),
                14,
            ]],
        ];

        yield [
            __DIR__ . '/Fixture/TemplateInMethodReturn.php',
            [[
                sprintf(NoForwardedClassTemplateRule::ERROR_MESSAGE, 'TElement', ElementQuery::class, Asset::class, 'extends'),
                14,
            ]],
        ];

        yield [
            __DIR__ . '/Fixture/InheritedMethodParameter.php',
            [[
                sprintf(NoForwardedClassTemplateRule::ERROR_MESSAGE, 'TElement', ElementQuery::class, Asset::class, 'extends'),
                14,
            ]],
        ];

        yield [__DIR__ . '/Fixture/SkipAbstractClass.php', []];
        yield [__DIR__ . '/Fixture/SkipInterfaceBound.php', []];
        yield [__DIR__ . '/Fixture/SkipTypeInParent.php', []];
        yield [__DIR__ . '/Fixture/SkipOwnTemplate.php', []];
        yield [__DIR__ . '/Fixture/SkipNarrowedByChildClass.php', []];
        yield [__DIR__ . '/Fixture/SkipTemplateInMethodParameter.php', []];
        yield [__DIR__ . '/Fixture/SkipGenericBound.php', []];
        yield [__DIR__ . '/Fixture/SkipNarrowerDefault.php', []];
    }

    /**
     * @return string[]
     */
    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/config/configured_rule.neon'];
    }

    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(NoForwardedClassTemplateRule::class);
    }

    /**
     * @return list<Collector<Node, mixed>>
     */
    #[Override]
    protected function getCollectors(): array
    {
        return [
            self::getContainer()->getByType(ForwardedClassTemplateCollector::class),
            self::getContainer()->getByType(ParentClassTemplateTypesCollector::class),
        ];
    }
}
