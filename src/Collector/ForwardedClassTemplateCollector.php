<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Collector;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InClassNode;
use PHPStan\PhpDoc\Tag\TemplateTag;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\Generic\TemplateType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeTraverser;

/**
 * Collects class templates bound to an exact class, that are only passed to a generic parent.
 *
 * @implements Collector<InClassNode, list<array{string, int, string, string, string, string, int}>>
 */
final class ForwardedClassTemplateCollector implements Collector
{
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @param InClassNode $node
     * @return list<array{string, int, string, string, string, string, int}>|null the class name, the template position
     *                                                                            and name, the bound class name, the
     *                                                                            parent class name, its tag and the line
     */
    public function processNode(Node $node, Scope $scope): ?array
    {
        $classReflection = $node->getClassReflection();

        // abstract classes and interfaces are designed to have the type filled by their children
        if (! $classReflection->isClass() || $classReflection->isAbstract()) {
            return null;
        }

        $forwardedTemplates = [];

        foreach (array_values($classReflection->getTemplateTags()) as $position => $templateTag) {
            $boundClassName = $this->matchExactBoundClassName($templateTag);
            if ($boundClassName === null) {
                continue;
            }

            // the type is resolved from passed arguments
            if ($this->isUsedInMethodParameter($classReflection, $templateTag->getName())) {
                continue;
            }

            foreach ($this->resolveParentTypes($classReflection) as [$tagName, $parentType]) {
                if (! $this->isPassedToParent($templateTag->getName(), $parentType)) {
                    continue;
                }

                $forwardedTemplates[] = [
                    $classReflection->getName(),
                    $position,
                    $templateTag->getName(),
                    $boundClassName,
                    $parentType->getClassName(),
                    $tagName,
                    $node->getStartLine(),
                ];
            }
        }

        return $forwardedTemplates === [] ? null : $forwardedTemplates;
    }

    private function matchExactBoundClassName(TemplateTag $templateTag): ?string
    {
        $boundType = $templateTag->getBound();

        $boundClassReflections = $boundType->getObjectClassReflections();
        if (count($boundClassReflections) !== 1) {
            return null;
        }

        // interface or abstract class is still open
        $boundClassReflection = $boundClassReflections[0];
        if (! $boundClassReflection->isClass() || $boundClassReflection->isAbstract()) {
            return null;
        }

        // generic class has its own types to be filled
        if ($boundClassReflection->isGeneric()) {
            return null;
        }

        // default narrows the bound, so both types are used
        $defaultType = $templateTag->getDefault();
        if ($defaultType instanceof Type && ! $defaultType->equals($boundType)) {
            return null;
        }

        return $boundClassReflection->getName();
    }

    private function isUsedInMethodParameter(ClassReflection $classReflection, string $templateName): bool
    {
        foreach ($classReflection->getNativeReflection()->getMethods() as $methodReflection) {
            // skip inherited methods
            if ($methodReflection->getDeclaringClass()->getName() !== $classReflection->getName()) {
                continue;
            }

            // skip param types inherited from the parent method docblock
            if (strpos((string) $methodReflection->getDocComment(), $templateName) === false) {
                continue;
            }

            $extendedMethodReflection = $classReflection->getNativeMethod($methodReflection->getName());

            foreach ($extendedMethodReflection->getVariants() as $extendedParametersAcceptor) {
                foreach ($extendedParametersAcceptor->getParameters() as $extendedParameterReflection) {
                    if ($this->hasTemplate($extendedParameterReflection->getPhpDocType(), $templateName)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    private function hasTemplate(Type $type, string $templateName): bool
    {
        $hasTemplate = false;

        TypeTraverser::map($type, static function (Type $type, callable $traverse) use ($templateName, &$hasTemplate): Type {
            if ($type instanceof TemplateType && $type->getName() === $templateName) {
                $hasTemplate = true;
                return $type;
            }

            return $traverse($type);
        });

        return $hasTemplate;
    }

    /**
     * @return list<array{string, GenericObjectType}>
     */
    private function resolveParentTypes(ClassReflection $classReflection): array
    {
        $parentTypes = [];

        foreach ($classReflection->getExtendsTags() as $extendsTag) {
            if ($extendsTag->getType() instanceof GenericObjectType) {
                $parentTypes[] = ['extends', $extendsTag->getType()];
            }
        }

        foreach ($classReflection->getImplementsTags() as $implementsTag) {
            if ($implementsTag->getType() instanceof GenericObjectType) {
                $parentTypes[] = ['implements', $implementsTag->getType()];
            }
        }

        return $parentTypes;
    }

    private function isPassedToParent(string $templateName, GenericObjectType $genericObjectType): bool
    {
        foreach ($genericObjectType->getTypes() as $type) {
            if ($type instanceof TemplateType && $type->getName() === $templateName) {
                return true;
            }
        }

        return false;
    }
}
