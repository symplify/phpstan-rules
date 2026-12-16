<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Fixture;

use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\ElementInterface;
use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\ElementQuery;

/**
 * @template TKey of array-key
 * @template TElement of ElementInterface
 * @extends ElementQuery<TKey, TElement>
 */
class SkipInterfaceBound extends ElementQuery
{
}
