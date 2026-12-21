<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Symplify\PHPStanRules\Collector\ForwardedClassTemplateCollector;
use Symplify\PHPStanRules\Collector\ParentClassTemplateTypesCollector;

/**
 * @implements Rule<CollectedDataNode>
 * @see \Symplify\PHPStanRules\Tests\Rules\NoForwardedClassTemplateRule\NoForwardedClassTemplateRuleTest
 */
final class NoForwardedClassTemplateRule implements Rule
{
    /**
     * @var string
     */
    public const ERROR_MESSAGE = 'Template "%s" is only passed to generic parent "%s". Remove the @template and use "%s" directly in the @%s tag';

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
        /** @var array<string, list<list<array{string, int, string, string, string, string, int}>>> $forwardedTemplatesByFilePath */
        $forwardedTemplatesByFilePath = $node->get(ForwardedClassTemplateCollector::class);

        $ruleErrors = [];

        foreach ($forwardedTemplatesByFilePath as $filePath => $forwardedTemplatesByClass) {
            foreach (array_merge(...$forwardedTemplatesByClass) as $forwardedTemplate) {
                [$className, $position, $templateName, $boundClassName, $parentClassName, $tagName, $line] = $forwardedTemplate;

                // a child class uses another type, so the template is needed
                if ($this->isNarrowedByChildClass($node, $className, $position, $boundClassName)) {
                    continue;
                }

                $ruleErrors[] = RuleErrorBuilder::message(sprintf(
                    self::ERROR_MESSAGE,
                    $templateName,
                    $parentClassName,
                    $boundClassName,
                    $tagName
                ))
                    ->identifier('symplify.noForwardedClassTemplate')
                    ->file($filePath)
                    ->line($line)
                    ->build();
            }
        }

        return $ruleErrors;
    }

    private function isNarrowedByChildClass(
        CollectedDataNode $collectedDataNode,
        string $className,
        int $position,
        string $boundClassName
    ): bool {
        /** @var array<string, list<array{string, list<string|null>}>> $parentTypesByFilePath */
        $parentTypesByFilePath = $collectedDataNode->get(ParentClassTemplateTypesCollector::class);

        foreach ($parentTypesByFilePath as $parentTypes) {
            foreach ($parentTypes as [$parentClassName, $passedClassNames]) {
                if ($parentClassName !== $className || ! array_key_exists($position, $passedClassNames)) {
                    continue;
                }

                if ($passedClassNames[$position] !== $boundClassName) {
                    return true;
                }
            }
        }

        return false;
    }
}
