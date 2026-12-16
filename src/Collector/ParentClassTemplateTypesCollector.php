<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Collector;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InClassNode;
use PHPStan\Type\Generic\GenericObjectType;

/**
 * Collects types each class passes to its parent via "@extends", so a child class narrowing the parent template can be found.
 *
 * @implements Collector<InClassNode, array{string, list<string|null>}>
 */
final class ParentClassTemplateTypesCollector implements Collector
{
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @param InClassNode $node
     * @return array{string, list<string|null>}|null the parent class name and the class name of each passed type
     */
    public function processNode(Node $node, Scope $scope): ?array
    {
        foreach ($node->getClassReflection()->getExtendsTags() as $extendsTag) {
            $parentType = $extendsTag->getType();
            if (! $parentType instanceof GenericObjectType) {
                continue;
            }

            $passedClassNames = [];
            foreach ($parentType->getTypes() as $passedType) {
                $objectClassNames = $passedType->getObjectClassNames();
                $passedClassNames[] = count($objectClassNames) === 1 ? $objectClassNames[0] : null;
            }

            return [$parentType->getClassName(), $passedClassNames];
        }

        return null;
    }
}
