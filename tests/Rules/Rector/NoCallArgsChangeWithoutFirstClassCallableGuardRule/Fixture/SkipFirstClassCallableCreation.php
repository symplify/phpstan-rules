<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\Rector\NoCallArgsChangeWithoutFirstClassCallableGuardRule\Fixture;

use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\VariadicPlaceholder;
use Rector\Rector\AbstractRector;

final class SkipFirstClassCallableCreation extends AbstractRector
{
    public function refactor(FuncCall $funcCall): void
    {
        $funcCall->args = [new VariadicPlaceholder()];
    }
}
