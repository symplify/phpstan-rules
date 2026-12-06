<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\Rector\NoCallArgsChangeWithoutFirstClassCallableGuardRule\Fixture;

use PhpParser\Node\Attribute;
use Rector\Rector\AbstractRector;

final class SkipAttributeArgs extends AbstractRector
{
    public function refactor(Attribute $attribute): void
    {
        $attribute->args = [];
    }
}
