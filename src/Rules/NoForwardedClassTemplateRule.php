<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\PhpDoc\Tag\TemplateTag;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\Generic\TemplateType;

/**
 * @implements Rule<InClassNode>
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
        return InClassNode::class;
    }

    /**
     * @param InClassNode $node
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $node->getClassReflection();

        // abstract classes and interfaces are designed to have the type filled by their children
        if (! $classReflection->isClass() || $classReflection->isAbstract()) {
            return [];
        }

        $ruleErrors = [];

        foreach ($classReflection->getTemplateTags() as $templateTag) {
            $boundClassName = $this->matchConcreteBoundClassName($templateTag);
            if ($boundClassName === null) {
                continue;
            }

            foreach ($this->resolveParentTypesByTagName($classReflection) as $tagName => $parentTypes) {
                foreach ($parentTypes as $parentType) {
                    if (! $this->isTemplatePassedToParent($templateTag, $parentType)) {
                        continue;
                    }

                    $ruleErrors[] = RuleErrorBuilder::message(sprintf(
                        self::ERROR_MESSAGE,
                        $templateTag->getName(),
                        $parentType->getClassName(),
                        $boundClassName,
                        $tagName
                    ))
                        ->identifier('symplify.noForwardedClassTemplate')
                        ->build();
                }
            }
        }

        return $ruleErrors;
    }

    /**
     * Interface or abstract bound is still open, there is no exact type to use instead
     */
    private function matchConcreteBoundClassName(TemplateTag $templateTag): ?string
    {
        $boundClassReflections = $templateTag->getBound()
            ->getObjectClassReflections();
        if (count($boundClassReflections) !== 1) {
            return null;
        }

        $boundClassReflection = $boundClassReflections[0];
        if (! $boundClassReflection->isClass() || $boundClassReflection->isAbstract()) {
            return null;
        }

        return $boundClassReflection->getName();
    }

    /**
     * @return array<string, GenericObjectType[]>
     */
    private function resolveParentTypesByTagName(ClassReflection $classReflection): array
    {
        $parentTypes = [
            'extends' => [],
            'implements' => [],
        ];

        foreach ($classReflection->getExtendsTags() as $extendsTag) {
            if ($extendsTag->getType() instanceof GenericObjectType) {
                $parentTypes['extends'][] = $extendsTag->getType();
            }
        }

        foreach ($classReflection->getImplementsTags() as $implementsTag) {
            if ($implementsTag->getType() instanceof GenericObjectType) {
                $parentTypes['implements'][] = $implementsTag->getType();
            }
        }

        return $parentTypes;
    }

    private function isTemplatePassedToParent(TemplateTag $templateTag, GenericObjectType $genericObjectType): bool
    {
        foreach ($genericObjectType->getTypes() as $type) {
            if ($type instanceof TemplateType && $type->getName() === $templateTag->getName()) {
                return true;
            }
        }

        return false;
    }
}
