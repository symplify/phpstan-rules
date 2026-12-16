<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Fixture;

use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\Asset;
use Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\Source\ElementProvider;

/**
 * @template TElement of Asset = Asset
 * @implements ElementProvider<TElement>
 */
final class ForwardedToImplements implements ElementProvider
{
}
