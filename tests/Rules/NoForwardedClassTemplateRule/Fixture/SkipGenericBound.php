<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Fixture;

use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\AssetCollection;
use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\AssetRepository;

/**
 * @template TCollection of AssetCollection
 * @extends AssetRepository<TCollection>
 */
final class SkipGenericBound extends AssetRepository
{
}
