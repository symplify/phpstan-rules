<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Collector\Rector;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Unset_;
use PhpParser\Node\VariadicPlaceholder;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ObjectType;
use Rector\Rector\AbstractRector;

/**
 * Collects lines in Rector rules that change args of a call, e.g. "unset($funcCall->args[0])"
 *
 * @implements Collector<Node, list<int>>
 */
final class CallArgsChangeCollector implements Collector
{
    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @return list<int>|null
     */
    public function processNode(Node $node, Scope $scope): ?array
    {
        if ($node instanceof Assign) {
            if ($this->isFirstClassCallableCreation($node, $scope)) {
                return null;
            }

            $changedExprs = [$node->var];
        } elseif ($node instanceof Unset_) {
            $changedExprs = $node->vars;
        } else {
            return null;
        }

        $classReflection = $scope->getClassReflection();
        if (! $classReflection instanceof ClassReflection || ! $classReflection->is(AbstractRector::class)) {
            return null;
        }

        $lines = [];
        foreach ($changedExprs as $changedExpr) {
            if ($this->isCallArgsFetch($changedExpr, $scope)) {
                $lines[] = $changedExpr->getStartLine();
            }
        }

        if ($lines === []) {
            return null;
        }

        return $lines;
    }

    private function isCallArgsFetch(Expr $expr, Scope $scope): bool
    {
        if ($expr instanceof ArrayDimFetch) {
            $expr = $expr->var;
        }

        if (! $expr instanceof PropertyFetch) {
            return false;
        }

        if (! $expr->name instanceof Identifier || $expr->name->toString() !== 'args') {
            return false;
        }

        $callerType = $scope->getType($expr->var);
        if (! (new ObjectType(CallLike::class))->isSuperTypeOf($callerType)->yes()) {
            return false;
        }

        // "new SomeClass(...)" is not valid PHP
        return ! (new ObjectType(New_::class))->isSuperTypeOf($callerType)->yes();
    }

    /**
     * Changing a call into first-class callable, e.g. "$funcCall->args = [new VariadicPlaceholder()]"
     */
    private function isFirstClassCallableCreation(Assign $assign, Scope $scope): bool
    {
        $assignedType = $scope->getType($assign->expr);
        if (! $assignedType->isArray()->yes()) {
            return false;
        }

        return (new ObjectType(VariadicPlaceholder::class))->isSuperTypeOf($assignedType->getIterableValueType())->yes();
    }
}
