<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Fixture;

use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\Asset;
use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\ElementQuery;

/**
 * @template TElement of Asset
 * @extends ElementQuery<array-key, TElement>
 */
class SameTypeInChildClass extends ElementQuery
{
}

/**
 * @extends SameTypeInChildClass<Asset>
 */
final class ChildAssetQuery extends SameTypeInChildClass
{
}
