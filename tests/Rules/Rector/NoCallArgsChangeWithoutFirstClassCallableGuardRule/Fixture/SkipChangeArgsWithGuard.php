<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Tests\Rules\Rector\NoCallArgsChangeWithoutFirstClassCallableGuardRule\Fixture;

use PhpParser\Node\Expr\FuncCall;
use Rector\Rector\AbstractRector;

final class SkipChangeArgsWithGuard extends AbstractRector
{
    public function refactor(FuncCall $funcCall): void
    {
        if ($funcCall->isFirstClassCallable()) {
            return;
        }

        unset($funcCall->args[0]);
    }
}
