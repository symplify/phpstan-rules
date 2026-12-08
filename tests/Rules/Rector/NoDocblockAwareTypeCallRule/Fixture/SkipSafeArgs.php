<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\Rector\NoDocblockAwareTypeCallRule\Fixture;

use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use Rector\NodeTypeResolver\NodeTypeResolver;

final class SkipSafeArgs
{
    public function run(NodeTypeResolver $nodeTypeResolver, Scope $scope, Variable $variable): void
    {
        $nodeTypeResolver->getType(new Name('SomeClass'));
        $nodeTypeResolver->getType(new New_(new Name('SomeClass')));
        $nodeTypeResolver->getType(new String_('value'));
        $nodeTypeResolver->getNativeType($variable);
        $scope->getNativeType($variable);
    }
}
