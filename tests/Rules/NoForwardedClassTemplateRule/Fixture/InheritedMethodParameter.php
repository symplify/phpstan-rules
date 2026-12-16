<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Fixture;

use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\Asset;
use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\ElementQuery;

/**
 * @template TElement of Asset
 * @extends ElementQuery<array-key, TElement>
 */
final class InheritedMethodParameter extends ElementQuery
{
    public function populate(array $elements): void
    {
    }
}
