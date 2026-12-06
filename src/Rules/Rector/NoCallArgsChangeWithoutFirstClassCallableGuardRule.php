<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Rules\Rector;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Symplify\PHPStanRules\Collector\Rector\CallArgsChangeCollector;
use Symplify\PHPStanRules\Collector\Rector\FirstClassCallableGuardCollector;

/**
 * In Rector rules, changing args of "foo(...)" removes or replaces the "..." and turns a closure into a call
 *
 * @see \Symplify\PHPStanRules\Tests\Rules\Rector\NoCallArgsChangeWithoutFirstClassCallableGuardRule\NoCallArgsChangeWithoutFirstClassCallableGuardRuleTest
 *
 * @implements Rule<CollectedDataNode>
 */
final class NoCallArgsChangeWithoutFirstClassCallableGuardRule implements Rule
{
    /**
     * @var string
     */
    public const ERROR_MESSAGE = 'Call args are changed, but first-class callables are not skipped. Add "if ($node->isFirstClassCallable()) { return null; }" first.';

    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    /**
     * @param CollectedDataNode $node
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $guardedFiles = $node->get(FirstClassCallableGuardCollector::class);

        $ruleErrors = [];
        foreach ($node->get(CallArgsChangeCollector::class) as $file => $collectedLines) {
            if (isset($guardedFiles[$file])) {
                continue;
            }

            foreach ($collectedLines as $collectedLine) {
                foreach ($collectedLine as $line) {
                    $ruleErrors[] = RuleErrorBuilder::message(self::ERROR_MESSAGE)
                        ->identifier('rector.callArgsChangeWithoutFirstClassCallableGuard')
                        ->file($file)
                        ->line($line)
                        ->build();
                }
            }
        }

        return $ruleErrors;
    }
}
