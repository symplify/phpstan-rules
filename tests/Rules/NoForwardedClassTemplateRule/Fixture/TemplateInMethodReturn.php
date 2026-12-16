<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Fixture;

use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\Asset;
use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\ElementQuery;

/**
 * @template TElement of Asset
 * @extends ElementQuery<array-key, TElement>
 */
final class TemplateInMethodReturn extends ElementQuery
{
    /**
     * @return self<TElement>
     */
    public function limit(): self
    {
        return $this;
    }
}
