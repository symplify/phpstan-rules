<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source;

/**
 * @template TKey of array-key
 * @template TElement of ElementInterface
 */
class ElementQuery
{
    /**
     * @param TElement[] $elements
     */
    public function populate(array $elements): void
    {
    }
}
