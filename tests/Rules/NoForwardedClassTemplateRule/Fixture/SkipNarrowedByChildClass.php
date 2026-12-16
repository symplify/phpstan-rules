<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Fixture;

use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\Asset;
use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\ElementQuery;
use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\VideoAsset;

/**
 * @template TElement of Asset
 * @extends ElementQuery<array-key, TElement>
 */
class SkipNarrowedByChildClass extends ElementQuery
{
}

/**
 * @extends SkipNarrowedByChildClass<VideoAsset>
 */
final class VideoAssetQuery extends SkipNarrowedByChildClass
{
}
