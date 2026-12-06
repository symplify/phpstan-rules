<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\Rector\NoCallArgsChangeWithoutFirstClassCallableGuardRule\Fixture;

use PhpParser\Node\Expr\FuncCall;

final class SkipNonRectorClass
{
    public function run(FuncCall $funcCall): void
    {
        unset($funcCall->args[0]);
    }
}
