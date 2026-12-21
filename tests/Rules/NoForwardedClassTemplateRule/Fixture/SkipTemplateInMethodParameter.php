<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Fixture;

use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\Asset;
use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\ElementQuery;

/**
 * @template TElement of Asset
 * @extends ElementQuery<array-key, TElement>
 */
final class SkipTemplateInMethodParameter extends ElementQuery
{
    /**
     * @param TElement[] $elements
     */
    public function __construct(array $elements)
    {
    }
}
