<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\Rector\NoDocblockAwareTypeCallRule\Fixture;

use PhpParser\Node\Expr\Variable;
use PHPUnit\Framework\TestCase;
use Rector\NodeTypeResolver\NodeTypeResolver;

final class SkipTestCase extends TestCase
{
    public function test(NodeTypeResolver $nodeTypeResolver, Variable $variable): void
    {
        $nodeTypeResolver->getType($variable);
    }
}
