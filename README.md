# PHPStan Rules

[![Downloads](https://img.shields.io/packagist/dt/symplify/phpstan-rules.svg?style=flat-square)](https://packagist.org/packages/symplify/phpstan-rules/stats)

Set of 80+ PHPStan fun and practical rules that check:

* clean architecture, logical errors,
* naming, class namespace locations
* accidental visibility override,
* and Symfony, Doctrine or PHPUnit ~~best~~ proven practices.

Useful for any type of PHP project, from legacy to modern stack.

<br>

## Install

```bash
composer require symplify/phpstan-rules --dev
```

*Note: Make sure you use [`phpstan/extension-installer`](https://github.com/phpstan/extension-installer#usage) to load necessary service configs.*

<br>


## Usage

Configuration should be added to your `phpstan.neon` file.

<br>

All rule sets load automatically via `phpstan/extension-installer` - no `includes:` needed. Most are **enabled by default**, toggle them in `phpstan.neon`:

```yaml
parameters:
    symplify:
        # enabled by default
        naming: true
        complexity: true
        configurable: true
        static: true
        modern: true
        symfony: true
        symfonyConfig: true
        doctrine: true
        phpunit: true

        # disabled by default
        mocks: false
        ctor: false
```

*Note: If you included the sets manually before, remove those `includes:` lines - PHPStan reports duplicated includes.*

*Tip: Prefer the group toggles above (`true`/`false`) over registering individual rules by class. Groups are the stable public API; specific rules get added or removed based on real-world testing, so a hard-coded rule list can break on upgrade. The exception is configurable rules, which you wire up explicitly on purpose.*

<br>

### Symfony/Laravel container `->get()`/`->make()` return type extensions

Want sharper type inference? The return type extensions are **disabled by default** — enable the ones that fit your stack:

```yaml
parameters:
    symplify:
        symfonyReturnType: true
        laravelReturnType: true
        pathStrings: true
```

* `symfonyReturnType` resolves
    * `$container->get(SomeService::class)` to `SomeService` and
    * Symfony Finder's `$splFileInfo->getRealPath()` to `string`

```php
$service = $container->get(SomeService::class);
// $service is now known as SomeService, instead of plain object
```

* `laravelReturnType` does the same for Laravel's `$container->make(SomeService::class)`
* `pathStrings` narrows `getcwd()`, `dirname()` and `realpath()` to `string`:

<br>

But at start, make baby steps with one rule at a time:

Jump to: [Symfony-specific rules](#3-symfony-specific-rules), [Doctrine-specific rules](#2-doctrine-specific-rules), [PHPUnit-specific rules](#4-phpunit-specific-rules) or [PHPUnit mock rules](#5-phpunit-mock-rules).

<br>

## Special rules

### NewOverSettersRule

If a class is always created with the same set of setters, pass the values via constructor instead. It makes the object state explicit, safer and easier to test:

```php
$human = new Human();
$human->setName('Tomas');
$human->setAge(35);
```

:x:

<br>

```php
$human = new Human(name: 'Tomas', age: 35);
```

:+1:

<br>

Both `set*` and `add*` method prefixes are treated as setters. The rule is intentionally conservative — it only reports a class instantiated **at least twice** with the same set of setters each time. It skips Doctrine entities, Symfony `Kernel` subclasses, vendor code and `new` + setters blocks interrupted by a `return` or `throw`.

This rule is disabled by default. Enable it with the `ctor` parameter:

```yaml
parameters:
    symplify:
        ctor: true
```

<br>

### ParamNameToTypeConventionRule

By convention, we can define parameter type by its name. If we know the "userId" is always an `int`, PHPStan can warn us about it and let us know to fill the type.

```yaml
services:
    -
        class: Symplify\PHPStanRules\Rules\Convention\ParamNameToTypeConventionRule
        tags: [phpstan.rules.rule]
        arguments:
            paramNamesToTypes:
                userId: int
```

```php
function run($userId)
{
}
```

:x:

<br>

```php
function run(int $userId)
{
}
```

:+1:

<br>

### CheckRequiredInterfaceInContractNamespaceRule

Interface must be located in "Contract", "Contracts", "Interface" or "Interfaces" namespace

```yaml
rules:
    - Symplify\PHPStanRules\Rules\CheckRequiredInterfaceInContractNamespaceRule
```

```php
namespace App\Repository;

interface ProductRepositoryInterface
{
}
```

:x:

<br>

```php
namespace App\Contract\Repository;

interface ProductRepositoryInterface
{
}
```

:+1:

<br>

### ClassNameRespectsParentSuffixRule

Class should have suffix "%s" to respect parent type

:wrench: **configure it!**

```yaml
services:
    -
        class: Symplify\PHPStanRules\Rules\ClassNameRespectsParentSuffixRule
        tags: [phpstan.rules.rule]
        arguments:
            parentClasses:
                - Symfony\Component\Console\Command\Command
```

↓

```php
class Some extends Command
{
}
```

:x:

<br>

```php
class SomeCommand extends Command
{
}
```

:+1:

<br>

### StringFileAbsolutePathExistsRule

Absolute file path must exist. Checked suffixes are "yaml", "yml", "sql", "php" and "json".

```yaml
rules:
    - Symplify\PHPStanRules\Rules\StringFileAbsolutePathExistsRule
```

```php
// missing file path
return __DIR__  . '/some_file.yml';
```

:x:

<br>

```php
// correct file path
return __DIR__  . '/../fixtures/some_file.yml';
```

:+1:


<br>

### NoArrayMapWithArrayCallableRule

Array map with array callable is not allowed. Use anonymous/arrow function instead, to get better static analysis

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Complexity\NoArrayMapWithArrayCallableRule
```

```php
$items = ['apple', 'banana', 'orange'];
$items = array_map(['SomeClass', 'method'], $items);
```

:x:

<br>

```php
$items = ['apple', 'banana', 'orange'];
$items = array_map(function ($item) {
    return $this->method($item);
}, $items);
```

:+1:

<br>

### NoConstructorOverrideRule

Possible __construct() override, this can cause missing dependencies or setup

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Complexity\NoConstructorOverrideRule
```

```php
class ParentClass
{
    public function __construct(private string $dependency)
    {
    }
}

class SomeClass extends ParentClass
{
    public function __construct()
    {
    }
}
```

:x:

<br>

```php
final class SomeClass extends ParentClass
{
    public function __construct(private string $dependency)
    {
    }
}
```

:+1:

<br>



### ExplicitClassPrefixSuffixRule

Interface have suffix of "Interface", trait have "Trait" suffix exclusively

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Explicit\ExplicitClassPrefixSuffixRule
```

Reported under these identifiers:

```yaml
- identifier: symplify.explicitAbstractPrefixName
- identifier: symplify.explicitInterfaceSuffixName
- identifier: symplify.explicitTraitSuffixName
```

```php
<?php

interface NotSuffixed
{
}

trait NotSuffixed
{
}

abstract class NotPrefixedClass
{
}
```

:x:

<br>

```php
<?php

interface SuffixedInterface
{
}

trait SuffixedTrait
{
}

abstract class AbstractClass
{
}
```

:+1:

<br>

### ForbiddenArrayMethodCallRule

Array method calls [$this, "method"] are not allowed. Use explicit method instead to help PhpStorm, PHPStan and Rector understand your code

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Complexity\ForbiddenArrayMethodCallRule
```

```php
usort($items, [$this, "method"]);
```

:x:

<br>

```php
usort($items, function (array $apples) {
    return $this->method($apples);
};
```

:+1:

<br>

### NoJustPropertyAssignRule

Instead of assigning service property to a variable, use the property directly

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Complexity\NoJustPropertyAssignRule
```

```php
class SomeClass
{
    // ...

    public function run()
    {
        $someService = $this->someService;
        $someService->run();
    }
}
```

:x:

<br>

```php
class SomeClass
{
    // ...

    public function run()
    {
        $this->someService->run();
    }
}
```

:+1:

<br>

### ForbiddenExtendOfNonAbstractClassRule

Only abstract classes can be extended

```yaml
rules:
    - Symplify\PHPStanRules\Rules\ForbiddenExtendOfNonAbstractClassRule
```

```php
final class SomeClass extends ParentClass
{
}

class ParentClass
{
}
```

:x:

<br>

```php
abstract class ParentClass
{
}
```

:+1:

<br>

### ForbiddenNewArgumentRule

Type "%s" is forbidden to be created manually with `new X()`. Use service and constructor injection instead

```yaml
services:
    -
        class: Symplify\PHPStanRules\Rules\Complexity\ForbiddenNewArgumentRule
        tag: [phpstan.rules.rule]
        arguments:
            forbiddenTypes:
                - RepositoryService
```

↓

```php
class SomeService
{
    public function run()
    {
        $repositoryService = new RepositoryService();
        $item = $repositoryService->get(1);
    }
}
```

:x:

<br>

```php
class SomeService
{
    public function __construct(private RepositoryService $repositoryService)
    {
    }

    public function run()
    {
        $item = $this->repositoryService->get(1);
    }
}
```

:+1:

<br>

### ForbiddenFuncCallRule

Function `"%s()"` cannot be used/left in the code

:wrench: **configure it!**

```yaml
services:
    -
        class: Symplify\PHPStanRules\Rules\ForbiddenFuncCallRule
        tags: [phpstan.rules.rule]
        arguments:
            forbiddenFunctions:
                - dump

                # or with custom error message
                dump: 'seems you missed some debugging function'
```

↓

```php
dump('...');
```

:x:

<br>

```php
echo '...';
```

:+1:

<br>

### ForbiddenMultipleClassLikeInOneFileRule

Multiple class/interface/trait is not allowed in single file

```yaml
rules:
    - Symplify\PHPStanRules\Rules\ForbiddenMultipleClassLikeInOneFileRule
```

```php
// src/SomeClass.php
class SomeClass
{
}

interface SomeInterface
{
}
```

:x:

<br>

```php
// src/SomeClass.php
class SomeClass
{
}

// src/SomeInterface.php
interface SomeInterface
{
}
```

:+1:

<br>

### ForbiddenTraitRule

Trait is forbidden to use, use explicit service composition instead

```yaml
rules:
    - Symplify\PHPStanRules\Rules\ForbiddenTraitRule
```

```php
trait SomeTrait
{
}
```

:x:

<br>

```php
final class SomeService
{
}
```

:+1:

<br>

### ForbiddenSwitchRule

switch() is forbidden to use, use match() or early return instead

```yaml
rules:
    - Symplify\PHPStanRules\Rules\ForbiddenSwitchRule
```

```php
switch ($value) {
    case 1:
        return 'one';
    default:
        return 'many';
}
```

:x:

<br>

```php
return match ($value) {
    1 => 'one',
    default => 'many',
};
```

:+1:

<br>

### ForbiddenNodeRule

"%s" is forbidden to use

:wrench: **configure it!**

```yaml
services:
    -
        class: Symplify\PHPStanRules\Rules\ForbiddenNodeRule
        tags: [phpstan.rules.rule]
        arguments:
            forbiddenNodes:
                - PhpParser\Node\Expr\ErrorSuppress
```

```php
return @strlen('...');
```

:x:

<br>

```php
return strlen('...');
```

:+1:

<br>

### ForbiddenStaticClassConstFetchRule

Avoid static access of constants, as they can change value. Use interface and contract method instead

```yaml
rules:
    - Symplify\PHPStanRules\Rules\ForbiddenStaticClassConstFetchRule
```

```php
class SomeClass
{
    public function run()
    {
        return static::SOME_CONST;
    }
}
```

:x:

<br>

```php
class SomeClass
{
    public function run()
    {
        return self::SOME_CONST;
    }
}
```

:+1:

<br>

Skipped when a child class overrides the constant, as late static binding then changes the value on purpose. `static::class` is always allowed.

```php
class ParentClass
{
    protected const SOME_CONST = 'parent';

    public function run()
    {
        return static::SOME_CONST;
    }
}

class ChildClass extends ParentClass
{
    protected const SOME_CONST = 'child';
}
```

:+1:

<br>

### NoDynamicNameRule

Use explicit names over dynamic ones

```yaml
rules:
    - Symplify\PHPStanRules\Rules\NoDynamicNameRule
```

```php
class SomeClass
{
    public function old(): bool
    {
        return $this->${variable};
    }
}
```

:x:

<br>

```php
class SomeClass
{
    public function old(): bool
    {
        return $this->specificMethodName();
    }
}
```

:+1:

<br>

### NoEntityOutsideEntityNamespaceRule

Class with #[Entity] attribute must be located in "Entity" namespace to be loaded by Doctrine

```yaml
rules:
    - Symplify\PHPStanRules\Rules\NoEntityOutsideEntityNamespaceRule
```

```php
namespace App\ValueObject;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Product
{
}
```

:x:

<br>

```php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Product
{
}
```

:+1:

<br>

### NoGlobalConstRule

Global constants are forbidden. Use enum-like class list instead

```yaml
rules:
    - Symplify\PHPStanRules\Rules\NoGlobalConstRule
```

```php
const SOME_GLOBAL_CONST = 'value';
```

:x:

<br>

```php
class SomeClass
{
    public function run()
    {
        return self::SOME_CONST;
    }
}
```

:+1:

<br>

### NoReferenceRule

Use explicit return value over magic &reference

```yaml
rules:
    - Symplify\PHPStanRules\Rules\NoReferenceRule
```

```php
class SomeClass
{
    public function run(&$value)
    {
    }
}
```

:x:

<br>

```php
class SomeClass
{
    public function run($value)
    {
        return $value;
    }
}
```

:+1:

<br>

### NoReturnSetterMethodRule

Setter method cannot return anything, only set value

```yaml
rules:
    - Symplify\PHPStanRules\Rules\NoReturnSetterMethodRule
```

```php
final class SomeClass
{
    private $name;

    public function setName(string $name): int
    {
        return 1000;
    }
}
```

:x:

<br>

```php
final class SomeClass
{
    private $name;

    public function setName(string $name): void
    {
        $this->name = $name;
    }
}
```

:+1:

<br>

### NoTestMocksRule

Mocking "%s" class is forbidden. Use direct/anonymous class instead for better static analysis

```yaml
rules:
    - Symplify\PHPStanRules\Rules\PHPUnit\NoTestMocksRule
```

```php
use PHPUnit\Framework\TestCase;

final class SkipApiMock extends TestCase
{
    public function test()
    {
        $someTypeMock = $this->createMock(SomeType::class);
    }
}
```

:x:

<br>

```php
use PHPUnit\Framework\TestCase;

final class SkipApiMock extends TestCase
{
    public function test()
    {
        $someTypeMock = new class() implements SomeType {};
    }
}
```

:+1:

<br>

### PreferredClassRule

Instead of "%s" class/interface use "%s"

:wrench: **configure it!**

```yaml
services:
    -
        class: Symplify\PHPStanRules\Rules\PreferredClassRule
        tags: [phpstan.rules.rule]
        arguments:
            oldToPreferredClasses:
                SplFileInfo: CustomFileInfo
```

↓

```php
class SomeClass
{
    public function run()
    {
        return new SplFileInfo('...');
    }
}
```

:x:

<br>

```php
class SomeClass
{
    public function run()
    {
        return new CustomFileInfo('...');
    }
}
```

:+1:

<br>

### PreventParentMethodVisibilityOverrideRule

Change `"%s()"` method visibility to "%s" to respect parent method visibility.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\PreventParentMethodVisibilityOverrideRule
```

```php
class SomeParentClass
{
    public function run()
    {
    }
}

class SomeClass extends SomeParentClass
{
    protected function run()
    {
    }
}
```

:x:

<br>

```php
class SomeParentClass
{
    public function run()
    {
    }
}

class SomeClass extends SomeParentClass
{
    public function run()
    {
    }
}
```

:+1:

<br>

### RequireRouteNameToGenerateControllerRouteRule

To pass a controller class to generate() method, the controller must have "#[Route(name: self::class)]" above the __invoke() method

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\RequireRouteNameToGenerateControllerRouteRule
```

<br>

### SingleRequiredMethodRule

There must be maximum 1 @required method in the class. Merge it to one to avoid possible injection collision or duplicated injects.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\SingleRequiredMethodRule
```

<br>

### RequireAttributeNameRule

Attribute must have all names explicitly defined

```yaml
rules:
    - Symplify\PHPStanRules\Rules\RequireAttributeNameRule
```

```php
use Symfony\Component\Routing\Annotation\Route;

class SomeController
{
    #[Route("/path")]
    public function someAction()
    {
    }
}
```

:x:

<br>

```php
use Symfony\Component\Routing\Annotation\Route;

class SomeController
{
    #[Route(path: "/path")]
    public function someAction()
    {
    }
}
```

:+1:

<br>

### NoRouteTrailingSlashPathRule

Avoid trailing slash in route path, to prevent redirects and SEO issues

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoRouteTrailingSlashPathRule
```

<br>

### RequireAttributeNamespaceRule

Attribute must be located in "Attribute" namespace

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Domain\RequireAttributeNamespaceRule
```

```php
// app/Entity/SomeAttribute.php
namespace App\Controller;

#[\Attribute]
final class SomeAttribute
{
}
```

:x:

<br>

```php
// app/Attribute/SomeAttribute.php
namespace App\Attribute;

#[\Attribute]
final class SomeAttribute
{
}
```

:+1:

<br>

### RequireExceptionNamespaceRule

`Exception` must be located in "Exception" namespace

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Domain\RequireExceptionNamespaceRule
```

```php
// app/Controller/SomeException.php
namespace App\Controller;

final class SomeException extends Exception
{

}
```

:x:

<br>

```php
// app/Exception/SomeException.php
namespace App\Exception;

final class SomeException extends Exception
{
}
```

:+1:

<br>

### RequireUniqueEnumConstantRule

Enum constants "%s" are duplicated. Make them unique instead

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Enum\RequireUniqueEnumConstantRule
```

```php
use MyCLabs\Enum\Enum;

class SomeClass extends Enum
{
    private const YES = 'yes';

    private const NO = 'yes';
}
```

:x:

<br>

```php
use MyCLabs\Enum\Enum;

class SomeClass extends Enum
{
    private const YES = 'yes';

    private const NO = 'no';
}
```

:+1:

<br>

### SeeAnnotationToTestRule

Class "%s" is missing `@see` annotation with test case class reference

:wrench: **configure it!**

```yaml
services:
    -
        class: Symplify\PHPStanRules\Rules\SeeAnnotationToTestRule
        tags: [phpstan.rules.rule]
        arguments:
            requiredSeeTypes:
                - Rule
```

↓

```php
class SomeClass extends Rule
{
}
```

:x:

<br>

```php
/**
 * @see SomeClassTest
 */
class SomeClass extends Rule
{
}
```

:+1:

<br>

### UppercaseConstantRule

Constant "%s" must be uppercase

```yaml
rules:
    - Symplify\PHPStanRules\Rules\UppercaseConstantRule
```

```php
final class SomeClass
{
    public const some = 'value';
}
```

:x:

<br>

```php
final class SomeClass
{
    public const SOME = 'value';
}
```

:+1:

<br>

### ForeachCeptionRule

Avoid more than 3 nested foreach loops. Refactor to a flatter approach or to a collection to avoid high complexity

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Complexity\ForeachCeptionRule
```

```php
foreach ($items as $item) {
    foreach ($item->getChildren() as $child) {
        foreach ($child->getGrandchildren() as $grandchild) {
            foreach ($grandchild->getData() as $data) {
                // ...
            }
        }
    }
}
```

:x:

<br>

```php
foreach ($items as $item) {
    $this->processItem($item);
}
```

:+1:

<br>

### NoMissingVariableDimFetchRule

Dim fetch assign variable is missing, create it first

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Explicit\NoMissingVariableDimFetchRule
```

```php
final class SomeClass
{
    public function run()
    {
        $dim['key'] = 'value';
    }
}
```

:x:

<br>

```php
final class SomeClass
{
    public function run()
    {
        $dim = [];
        $dim['key'] = 'value';
    }
}
```

:+1:

<br>

### NoAdjacentCodeCoverageIgnoreRule

`@codeCoverageIgnoreEnd` followed right by `@codeCoverageIgnoreStart` is useless, remove both. `@codeCoverageIgnoreEnd` without previous `@codeCoverageIgnoreStart` is reported too

```yaml
rules:
    - Symplify\PHPStanRules\Rules\NoAdjacentCodeCoverageIgnoreRule
```

```php
// @codeCoverageIgnoreStart
$data[] = 'first';
// @codeCoverageIgnoreEnd
// @codeCoverageIgnoreStart
$data[] = 'second';
// @codeCoverageIgnoreEnd
```

:x:

<br>

```php
// @codeCoverageIgnoreStart
$data[] = 'first';
$data[] = 'second';
// @codeCoverageIgnoreEnd
```

:+1:

<br>

### NoMissnamedDocTagRule

Constant doc comment tag must be `@var`, not `@return` or other tags

```yaml
rules:
    - Symplify\PHPStanRules\Rules\NoMissnamedDocTagRule
```

```php
class SomeConstant
{
    /**
     * @return string
     */
    private const NAME = 'value';
}
```

:x:

<br>

```php
class SomeConstant
{
    /**
     * @var string
     */
    private const NAME = 'value';
}
```

:+1:

<br>

### NoValueObjectInServiceConstructorRule

Value object cannot be passed to constructor of a service. Pass it as a method argument instead

```yaml
rules:
    - Symplify\PHPStanRules\Rules\NoValueObjectInServiceConstructorRule
```

```php
final class SomeService
{
    public function __construct(private SomeValueObject $someValueObject)
    {
    }
}
```

:x:

<br>

```php
final class SomeService
{
    public function run(SomeValueObject $someValueObject)
    {
    }
}
```

:+1:

<br>

---

<br>

### NoPropertyToPropertyAssignRule

An object property must not be assigned from another object property of the same object - it keeps the same service under 2 names. Use the original property directly instead.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Complexity\NoPropertyToPropertyAssignRule
```

```php
$this->repository = $this->someRepository;
```

:x:

<br>

```php
// use $this->someRepository directly
```

:+1:

<br>

### NoForwardedClassTemplateRule

Class template bound to a concrete class, that is only passed to a generic parent, should be removed. Use the class directly in `@extends` or `@implements` instead. Abstract classes and templates bound to an interface or abstract class are skipped.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\NoForwardedClassTemplateRule
```

```php
/**
 * @template TKey of array-key
 * @template TElement of Asset
 * @extends ElementQuery<TKey, TElement>
 */
class AssetQuery extends ElementQuery
{
}
```

:x:

<br>

```php
/**
 * @extends ElementQuery<array-key, Asset>
 */
class AssetQuery extends ElementQuery
{
}
```

:+1:

<br>

### RequireArrayShapeReturnRule

A method that returns a packed array of 2-3 values - all named (`array{name: type}`) or all positional (`array{0: type, 1: type}`) - should declare that shape in its `@return`, so the caller knows each key/index and its type.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\RequireArrayShapeReturnRule
```

```php
public function run(): array
{
    return ['name' => $name, 'age' => $age];
}
```

:x:

<br>

```php
/**
 * @return array{name: string, age: int}
 */
public function run(): array
{
    return ['name' => $name, 'age' => $age];
}
```

:+1:

<br>

---

<br>

## 2. Doctrine-specific Rules

### NoStringTargetEntityRule

A Doctrine association attribute must reference its target entity as a class constant, not a string.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Doctrine\NoStringTargetEntityRule
```

```php
#[ManyToOne(targetEntity: 'App\Entity\Category')]
```

:x:

<br>

```php
#[ManyToOne(targetEntity: Category::class)]
```

:+1:

<br>

### NoReadonlyEntityClassRule

A Doctrine entity is hydrated via reflection without the constructor, so it must not be a `readonly` class. An entity is recognized by an `#[ORM\Entity]` attribute or a public static `loadMetadata()` method.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Doctrine\NoReadonlyEntityClassRule
```

```php
#[ORM\Entity]
final readonly class Product {}
```

:x:

<br>

```php
#[ORM\Entity]
final class Product {}
```

:+1:

<br>

### RequireQueryBuilderOnRepositoryRule

Prevents using `$entityManager->createQueryBuilder()` inside a repository class, use `$repository->createQueryBuilder()` as safer.

Builders that the repository shortcut cannot express are skipped: `update()`/`delete()` builders and `from()` on another entity than the repository's own one (e.g. cross-entity subqueries).

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Doctrine\RequireQueryBuilderOnRepositoryRule
```

```php
final class SomeRepository extends EntityRepository
{
    public function getSome(): array
    {
        return $this->getEntityManager()->createQueryBuilder()
            ->select('s')
            ->from(SomeEntity::class, 's')
            ->getQuery()
            ->getResult();
    }
}
```

:x:

<br>

```php
final class SomeRepository extends EntityRepository
{
    public function getSome(): array
    {
        return $this->createQueryBuilder('s')
            ->getQuery()
            ->getResult();
    }
}
```

:+1:

<br>

### NoGetRepositoryOutsideServiceRule

Instead of getting repository from EntityManager, use constructor injection and service pattern to keep code clean

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Doctrine\NoGetRepositoryOutsideServiceRule
```

```php
class SomeClass
{
    public function run(EntityManagerInterface $entityManager)
    {
        return $entityManager->getRepository(SomeEntity::class);
    }
}
```

:x:

<br>

```php
class SomeClass
{
    public function __construct(SomeEntityRepository $someEntityRepository)
    {
    }
}
```

:+1:

<br>

### NoParentRepositoryRule

Repository should not extend parent repository, as it can lead to tight coupling

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Doctrine\NoParentRepositoryRule
```

```php
use Doctrine\ORM\EntityRepository;

final class SomeRepository extends EntityRepository
{
}
```

:x:

<br>

```php
final class SomeRepository
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->repository = $entityManager->getRepository(SomeEntity::class);
    }
}
```

:+1:

<br>

### NoGetRepositoryOnServiceRepositoryEntityRule

Instead of calling "->getRepository(...::class)" service locator, inject service repository via constructor and use it directly

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Doctrine\NoGetRepositoryOnServiceRepositoryEntityRule
```

<br>

```php
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=SomeRepository::class)
 */
class SomeEntity
{
}
```

<br>

```php
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

final class SomeEntityRepository extends ServiceEntityRepository
{
}
```

<br>

```php
use Doctrine\ORM\EntityManagerInterface;

final class SomeService
{
    public function run(EntityManagerInterface $entityManager)
    {
        return $this->entityManager->getRepository(SomeEntity::class);
    }
}
```

:x:

<br>

```php
use Doctrine\ORM\EntityManagerInterface;

final class SomeService
{
    public function __construct(private SomeEntityRepository $someEntityRepository)
    {
    }
}
```

:+1:

<br>

---

<br>

## 3. Symfony-specific Rules

### FormTypeClassNameRule

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\FormTypeClassNameRule
```

Classes that extend `AbstractType` should have `*Type` suffix, to make it clear it's a form class.

<br>

### NoConstructorAndRequiredTogetherRule

Constructor injection and `#[Required]` method should not be used together in single class. Pick one, to keep architecture clean.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoConstructorAndRequiredTogetherRule
```

<br>

### NoGetDoctrineInControllerRule

Prevents using `$this->getDoctrine()` in controllers, to promote dependency injection.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoGetDoctrineInControllerRule
```

<br>

### NoGetInControllerRule

Prevents using `$this->get(...)` in controllers, to promote dependency injection.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoGetInControllerRule
```

<br>


### TaggedIteratorOverRepeatedServiceCallRuleTest

Instead of repeated "->call(%s, ...)" calls, pass services as tagged iterator argument to the constructor

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\ConfigClosure\TaggedIteratorOverRepeatedServiceCallRule
```

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ref;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(SomeService::class)
        ->call('setService', [ref('service1')])
        ->call('setService', [ref('service2')])
        ->call('setService', [ref('service3')]);
};
```

:x:

<br>

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(SomeService::class)
        ->arg('$services', tagged_iterator('SomeServiceTag'));
};
```

:+1:

<br>

### NoGetInCommandRule

Prevents using `$this->get(...)` in commands, to promote dependency injection.


```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoGetInCommandRule
```

<br>

### NoServiceSameNameSetClassRule

No need to duplicate service class and name. Use only "$services->set(%s::class)" instead

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\ConfigClosure\NoServiceSameNameSetClassRule
```

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(SomeService::class, SomeService::class);
};
```

:x:

<br>

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(SomeService::class);
};
```

<br>

### NoDuplicateArgsAutowireByTypeRule

Instead of passing "%s" to args(), remove the line and let autowiring handle it

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\ConfigClosure\NoDuplicateArgAutowireByTypeRule
    - Symplify\PHPStanRules\Rules\Symfony\ConfigClosure\NoDuplicateArgsAutowireByTypeRule
```

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(SomeService::class)
        ->args([
            ref(SomeService::class),
        ]);
};
```

:x:

<br>

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(SomeService::class);
};
```

:+1:

<br>

### AlreadyRegisteredAutodiscoveryServiceRule

Remove service, as already registered via autodiscovery ->load(), no need to set it twice.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\ConfigClosure\AlreadyRegisteredAutodiscoveryServiceRule
```

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->load('App\\', __DIR__ . '/../src')
        ->exclude([__DIR__ . '/src/Services']);

    $services->set(SomeService::class);
};
```

:x:

<br>

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->load('App\\', __DIR__ . '/../src')
        ->exclude([__DIR__ . '/src/Services']);
};
```

:+1:

<br>

### ServicesExcludedDirectoryMustExistRule

Services excluded path must exist. If not, remove it

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\ConfigClosure\ServicesExcludedDirectoryMustExistRule
```

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->serivces();

    $services->load('App\\', __DIR__ . '/../src')
        ->exclude([__DIR__ . '/this-path-does-not-exist']);
};
```

:x:

<br>

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services();

    $services->load('App\\', __DIR__ . '/../src')
        ->exclude([__DIR__ . '/../src/ValueObject']);
};
```

:+1:

<br>

### NoBundleResourceConfigRule

Avoid using configs in `*Bundle/Resources` directory. Move them to `/config` directory instead

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\ConfigClosure\NoBundleResourceConfigRule
```

<br>

### NoBareAndSecurityIsGrantedContentsRule

Instead of using one long "and" condition join, split into multiple standalone #[IsGranted] attributes

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoBareAndSecurityIsGrantedContentsRule
```

```php
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('has_role(ROLE_USER) and has_role(ROLE_ADMIN)')]
class SomeController
{
}
```

:x:

<br>

```php
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[IsGranted('ROLE_ADMIN')]
class SomeController
{
}
```

:+1:


### RequireIsGrantedEnumRule

Instead of string, use enum constant for #[IsGranted]

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\RequireIsGrantedEnumRule
```

```php
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class SomeController
{
}
```

:x:

<br>

```php
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(SomeEnum::ROLE_USER)]
class SomeController
{
}
```

:+1:


### NoRoutingPrefixRule

Avoid global route prefixing. Use single place for paths in @Route/#[Route] and improve static analysis instead.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoRoutingPrefixRule
```


```php
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routingConfigurator): void {
    $routingConfigurator->import(__DIR__ . '/some-path')
        ->prefix('/some-prefix');
};
```

:x:

<br>

```php
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routingConfigurator): void {
    $routingConfigurator->import(__DIR__ . '/some-path');
};
```

:+1:

<br>

### NoClassLevelRouteRule

Avoid class-level route prefixing. Use method route to keep single source of truth and focus

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoClassLevelRouteRule
```

```php
use Symfony\Component\Routing\Attribute\Route;

#[Route('/some-prefix')]
class SomeController
{
    #[Route('/some-action')]
    public function someAction()
    {
    }
}
```

:x:

<br>

```php
use Symfony\Component\Routing\Attribute\Route;

class SomeController
{
    #[Route('/some-prefix/some-action')]
    public function someAction()
    {
    }
}
```

:+1:

<br>


### NoFindTaggedServiceIdsCallRule

Instead of "$this->findTaggedServiceIds()" use more reliable registerForAutoconfiguration() and tagged iterator attribute. Those work outside any configuration and avoid missed tag errors

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoFindTaggedServiceIdsCallRule
```

<br>

### SingleArgEventDispatchRule

The event dispatch() method can have only 1 arg - the event object

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\SingleArgEventDispatchRule
```

```php
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class SomeClass
{
    public function __construct(
        private EventDispatcherInterface $eventDispatcher
    ) {
    }

    public function run()
    {
        $this->eventDispatcher->dispatch('event', 'another-arg');
    }
}
```

:x:

<br>

```php
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class SomeClass
{
    public function __construct(
        private EventDispatcherInterface $eventDispatcher
    ) {
    }

    public function run()
    {
        $this->eventDispatcher->dispatch(new EventObject());
    }
}
```

:+1:

<br>

### NoListenerWithoutContractRule

There should be no listeners modified in config. Use EventSubscriberInterface contract or #[AsEventListener] attribute and PHP instead

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoListenerWithoutContractRule
```

```php
class SomeListener
{
    public function onEvent()
    {
    }
}
```

:x:

<br>

```php
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class SomeListener implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'event' => 'onEvent',
        ];
    }

    public function onEvent()
    {
    }
}
```

:+1:

<br>

```php
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
class SomeListener
{
    public function __invoke()
    {
    }
}
```

:+1:

<br>

### RequireServiceRepositoryParentRule

Repository must extend *, so it can be injected as a service

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Doctrine\RequireServiceRepositoryParentRule
```

```php
final class SomeRepository
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        // ...
    }
}
```

:x:

<br>

```php
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class SomeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SomeEntity::class);
    }
}
```

:+1:

<br>

### NoDoctrineListenerWithoutContractRule

There should be no Doctrine listeners modified in config. Implement  "Document\Event\EventSubscriber" to provide events in the class itself

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Doctrine\NoDoctrineListenerWithoutContractRule
```

```php
class SomeListener
{
    public function onFlush()
    {
    }
}
```

:x:

<br>

```php
use Doctrine\Common\EventSubscriber;
use Doctrine\ODM\MongoDB\Events;

class SomeListener implements EventSubscriber
{
    public function onFlush()
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            Events::onFlush
        ];
    }
}
```

or

```php
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;

#[AsDoctrineListener(event: 'onFlush')]
class SomeListener
{
    public function onFlush()
    {
    }
}
```

:+1:


### NoStringInGetSubscribedEventsRule

Symfony getSubscribedEvents() method must contain only event class references, no strings

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoStringInGetSubscribedEventsRule
```

```php
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class SomeListener implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'event' => 'onEvent',
        ];
    }

    public function onEvent()
    {
    }
}
```

:x:

<br>

```php
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class SomeListener implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            Event::class => 'onEvent',
        ];
    }

    public function onEvent()
    {
    }
}
```

:+1:

<br>

### NoServiceAutowireDuplicateRule

Service `autowire()` is called as a duplicate of `$services->defaults()->autowire()`. Remove it on the service.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoServiceAutowireDuplicateRule
```

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();
    $services->defaults()->autowire();

    $services->set('some_service')
        ->autowire();
};
```

:x:

<br>

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();
    $services->defaults()->autowire();

    $services->set('some_service');
};
```

:+1:

<br>

### NoSetClassServiceDuplicationRule

Instead of `$services->set(X)->class(X)` that brings no value, use simple `$services->set(X)`

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\ConfigClosure\NoSetClassServiceDuplicationRule
```

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(SomeService::class)
        ->class(SomeService::class);
};
```

:x:

<br>

```php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(SomeService::class);
};
```

:+1:

<br>

### FileNameMatchesExtensionRule

The config uses a specific extension, but the file name does not match. Sync them to ease discovery.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\ConfigClosure\FileNameMatchesExtensionRule
```

```php
// wrong_name.php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return function (ContainerConfigurator $container) {
    $framework = $container->extension('framework');
};
```

:x:

<br>

```php
// framework.php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return function (ContainerConfigurator $container) {
    $framework = $container->extension('framework');
};
```

:+1:

<br>

---

<br>

### CommandMustHaveAsCommandAttributeRule

Every class that extends Symfony `Command` must declare the `#[AsCommand]` attribute. Skipped when `symfony/console` is not a `require` dependency (a `require-dev` only entry is ignored).

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\CommandMustHaveAsCommandAttributeRule
```

```php
final class ReportCommand extends Command
{
}
```

:x:

<br>

```php
#[AsCommand('app:report')]
final class ReportCommand extends Command
{
}
```

:+1:

<br>

### ConstraintMustHaveAttributeRule

Every class that extends Symfony `Constraint` must declare the `#[\Attribute]` attribute, so it can be used as an attribute on properties.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\ConstraintMustHaveAttributeRule
```

```php
final class UniqueEmail extends Constraint
{
}
```

:x:

<br>

```php
#[\Attribute]
final class UniqueEmail extends Constraint
{
}
```

:+1:

<br>

### PreferInterfaceInConstructorRule

A constructor dependency typed as a concrete Symfony/Doctrine class that has a same-named `*Interface` should use that interface instead - it blocks decoration otherwise.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\PreferInterfaceInConstructorRule
```

```php
public function __construct(
    private Router $router,
) {
}
```

:x:

<br>

```php
public function __construct(
    private RouterInterface $router,
) {
}
```

:+1:

<br>

---

<br>

### NoServiceJugglingRule

A service injected in `__construct()` or an `autowire*()` method must not be passed to another method of the same class. The called method has its own constructor, so it can take the service directly instead of receiving it through a parameter list.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoServiceJugglingRule
```

```php
public function run(): void
{
    $this->handle($this->userHelper);
}

public function handle(UserHelper $userHelper): void
{
}
```

:x:

<br>

```php
public function __construct(
    private readonly UserHelper $userHelper,
) {
}

public function run(): void
{
    $this->handle();
}

public function handle(): void
{
    // use $this->userHelper directly
}
```

:+1:

<br>

---

<br>

### NoNullableServiceInConstructorRule

A constructor service dependency must not be nullable - a service is always provided by the container, so `?SomeService` only hides that it is really required. Nullable is allowed on an abstract class (a child fills the dependency), on values that are not services (scalars, arrays, exceptions like `?Throwable $previous`, date value objects), and on data-holder classes in an `Entity`, `Event`, `DTO`, `Message`, `DAO`, `Token`, `Exception`, `Helper`, `ValueObject`, `Form\Type` or `Badge` namespace.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\NoNullableServiceInConstructorRule
```

```php
public function __construct(
    private readonly ?SomeService $someService,
) {
}
```

:x:

<br>

```php
public function __construct(
    private readonly SomeService $someService,
) {
}
```

:+1:

<br>

---

<br>

### PreferClassServiceReferenceRule

In a Symfony PHP config closure, when a `$services->alias('some.helper', SomeHelper::class)` points a string id at a class, a `service('some.helper')` reference should name the service by its class instead - `service(SomeHelper::class)`. Then the string alias nothing else asks for can be dropped.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\ConfigClosure\PreferClassServiceReferenceRule
```

```php
$services->alias('some.helper', SomeHelper::class);

$services->set(SomeConsumer::class)
    ->args([service('some.helper')]);
```

:x:

<br>

```php
$services->alias('some.helper', SomeHelper::class);

$services->set(SomeConsumer::class)
    ->args([service(SomeHelper::class)]);
```

:+1:

<br>

---

<br>

### PreferClassInDefinitionFetchRule

A container definition fetch that names a class by a plain string should use the class constant instead. The string is only flagged when it is a real class name; a service id string is left alone.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\PreferClassInDefinitionFetchRule
```

```php
$container->getDefinition('App\Helper\ColumnSchemaHelper');
```

:x:

<br>

```php
$container->getDefinition(ColumnSchemaHelper::class);
```

:+1:

<br>

### NoServiceSetterCallRule

In a PHP config closure, a setter injection wired by hand with `->call('setX', [service(...)])` should be a `#[Required]` attribute on the setter, so autowiring calls it. Only a `setXxx()` method fed a `service()` is reported; a container parameter or a non-setter call stays.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\ConfigClosure\NoServiceSetterCallRule
```

```php
$services->set(SomeService::class)
    ->call('setRepository', [service(SomeRepository::class)]);
```

:x:

<br>

```php
#[Required]
public function setRepository(SomeRepository $someRepository): void
{
    $this->someRepository = $someRepository;
}
```

:+1:

<br>

### NoAutoconfiguredServiceTagRule

When a PHP config closure's `defaults()` uses `autoconfigure()`, a `->tag()` that autoconfiguration already adds by interface (`console.command`, `form.type`, `kernel.event_subscriber`, `security.voter`, `twig.extension`, `validator.constraint_validator`) is redundant. Only a tag with no attributes of its own is reported.

```yaml
rules:
    - Symplify\PHPStanRules\Rules\Symfony\ConfigClosure\NoAutoconfiguredServiceTagRule
```

```php
$services->defaults()->autoconfigure();

$services->set(SomeSubscriber::class)
    ->tag('kernel.event_subscriber');
```

:x:

<br>

```php
$services->defaults()->autoconfigure();

$services->set(SomeSubscriber::class);
```

:+1:

<br>

---

<br>

## 4. PHPUnit-specific Rules

### NoAssertFuncCallInTestsRule

Avoid using assert*() functions in tests, as they can lead to false positives

```yaml
rules:
    - Symplify\PHPStanRules\Rules\PHPUnit\NoAssertFuncCallInTestsRule
```

<br>

### PublicStaticDataProviderRule

PHPUnit data provider method "%s" must be public

```yaml
rules:
    - Symplify\PHPStanRules\Rules\PHPUnit\PublicStaticDataProviderRule
```

```php
use PHPUnit\Framework\TestCase;

final class SomeTest extends TestCase
{
    /**
     * @dataProvider dataProvider
     */
    public function test(): array
    {
        return [];
    }

    protected function dataProvider(): array
    {
        return [];
    }
}
```

:x:

<br>

```php
use PHPUnit\Framework\TestCase;

final class SomeTest extends TestCase
{
    /**
     * @dataProvider dataProvider
     */
    public function test(): array
    {
        return [];
    }

    public static function dataProvider(): array
    {
        return [];
    }
}
```

:+1:

<br>

## 5. PHPUnit Mock Rules

* Do you use extensive mocking in your PHPUnit tests?
* Do you want to keep your tests clean, maintainable and avoid upgrade hell in the future?
* Do you want to have tests that actually test something?

This set is for you! Enable all mocking rules with single parameter in your `phpstan.neon`:

```yaml
parameters:
    symplify:
        mocks: true
```

<br>

### NoMockObjectAndRealObjectPropertyRule

Avoid using one property for both real object and mock object. Use separate properties or single type instead

```php
$this->service = $this->createMock(Service::class);
$this->service = new Service();
```

:x:

<br>

```php
$this->someMock = $this->createMock(AnotherService::class);

$this->realService = new Service();
```

:+1:

<br>

### NoDoubleConsecutiveTestMockRule

Do not use `willReturnOnConsecutiveCalls()` and `willReturnCallback()` on the same mock. Use `willReturnCallback()` only instead to make the test more clear.

```php
use PHPUnit\Framework\TestCase;

final class SomeTest extends TestCase
{
    public function test()
    {
        $this->createMock('SomeClass')
            ->expects($this->exactly(2))
            ->method('someMethod')
            ->willReturnCallback(function () {
                return 'first';
            })
            ->willReturnOnConsecutiveCalls('first');
    }
}
```

:x:

<br>

```php
use PHPUnit\Framework\TestCase;

final class SomeTest extends TestCase
{
    public function test()
    {
        $this->createMock('SomeClass')
            ->expects($this->exactly(2))
            ->method('someMethod')
            ->willReturnCallback(function () {
                return 'first';
            });
    }
}
```

:+1:

<br>

### AvoidAnyExpectsRule

Disallow usage of `any()` expectation in mocks to ensure that all mock interactions are explicitly defined and verified.

```php
$someMock = $this->createMock(Service::class);
$someMock->expects($this->any())
    ->method('calculate')
    ->willReturn(10);
```

:x:

<br>

```php
$someMock = $this->createMock(Service::class);
$someMock->expects($this->once())
    ->method('calculate')
    ->willReturn(10);
```

:+1:

<br>

### NoWithOnStubRule

Disallow `with()` on stubs (mocks without `expects()`). PHPUnit deprecates `with()` on test stubs because they silently swallow argument mismatches.

```php
$someMock = $this->createMock(Service::class);
$someMock->method('calculate')
    ->with(10)
    ->willReturn(20);
```

:x:

<br>

```php
$someMock = $this->createMock(Service::class);
$someMock->expects($this->once())
    ->method('calculate')
    ->with(10)
    ->willReturn(20);
```

:+1:

<br>

### RequireAtLeastOneRule

Disallow `atLeast(0)` on mock expectations, as it matches any number of calls (including zero) and provides no real verification. Require a value of `1` or higher.

```php
$someMock = $this->createMock(Service::class);
$someMock->expects($this->atLeast(0))
    ->method('calculate')
    ->willReturn(10);
```

:x:

<br>

```php
$someMock = $this->createMock(Service::class);
$someMock->expects($this->atLeast(1))
    ->method('calculate')
    ->willReturn(10);
```

:+1:

<br>

### NoEntityMockingRule, NoDocumentMockingRule

Instead of entity or document mocking, create object directly to get better type support

```php
use PHPUnit\Framework\TestCase;

final class SomeTest extends TestCase
{
    public function test()
    {
        $someEntityMock = $this->createMock(SomeEntity::class);
    }
}
```

:x:

<br>

```php
use PHPUnit\Framework\TestCase;

final class SomeTest extends TestCase
{
    public function test()
    {
        $someEntityMock = new SomeEntity();
    }
}
```

:+1:

<br>

## 6. Type Extensions and Error Formatter

These extensions were merged from the now-deprecated [`symplify/phpstan-extensions`](https://github.com/symplify/phpstan-extensions)
package. They load automatically once `phpstan/extension-installer` is set up - no extra
configuration is needed.

<br>

### `symplify` Error Formatter

A compact error format with pre-escaped, regex-ready messages that are easy to copy into
your `ignoreErrors` list. File paths are printed with line numbers and stay clickable in
the terminal (works best with [anthraxx/intellij-awesome-console](https://github.com/anthraxx/intellij-awesome-console)).

Enable it in your `phpstan.neon`:

```yaml
parameters:
    errorFormat: symplify
```

or on the command line:

```bash
vendor/bin/phpstan analyse --error-format symplify
```

<br>

### RepositoryMethodMustHaveReturnTypeRule

Every public method of a `*Repository` class must declare a return type - a repository is a data-access contract, a missing return type hides what a query hands back:

```php
final class ItemRepository
{
    public function findActive()
    {
    }
}
```

:x:

<br>

```php
final class ItemRepository
{
    public function findActive(): array
    {
    }
}
```

:+1:

<br>

### NoPublicNonActionMethodInControllerRule

Only route actions - `*Action()` and `__invoke()` - can be public in a controller. Magic methods, `#[Required]` setters, methods required by a parent class or interface and event subscriber listeners are skipped:

```php
final class ProductController
{
    public function helper()
    {
    }
}
```

:x:

<br>

```php
final class ProductController
{
    protected function helper()
    {
    }
}
```

:+1:

<br>

### NullablePropertyGetterMustReturnNullableRule

A getter of a nullable property must not declare a non-nullable return type - otherwise it lies about the value it can return:

```php
private ?string $name = null;

public function getName(): string
{
    return $this->name;
}
```

:x:

<br>

```php
private ?string $name = null;

public function getName(): ?string
{
    return $this->name;
}
```

:+1:

<br>

### MockedMethodReturnMustMatchNativeTypeRule

The value passed to a mocked `->method('x')->willReturn()` must match the native return type of `x()`, so the mock stays a faithful double. Disabled by default, enable it with the `mocks` parameter:

```php
// getName(): string
$mock->method('getName')->willReturn(123);
```

:x:

<br>

```php
// getName(): string
$mock->method('getName')->willReturn('Tomas');
```

:+1:

<br>

```yaml
parameters:
    symplify:
        mocks: true
```

<br>

### NoReadonlyApiParamRule

A promoted constructor property documented `@api` in its `@param` is part of the public API and may be swapped via reflection in tests, so it must not be `readonly`:

```php
/**
 * @param SomeService $service @api
 */
public function __construct(
    private readonly SomeService $service,
) {
}
```

:x:

<br>

```php
/**
 * @param SomeService $service @api
 */
public function __construct(
    private SomeService $service,
) {
}
```

:+1:

<br>

### Type Extensions

Always-on return type extensions that sharpen PHPStan inference for common framework calls:

* **`ContainerGetReturnTypeExtension`** - `$container->get(SomeService::class)` returns
  `SomeService` instead of plain `object` (Symfony `ContainerInterface`).

* **`LaravelContainerMakeTypeExtension`** - `$container->make(SomeService::class)` and
  `->get(SomeService::class)` return `SomeService` (Laravel `Illuminate\Container\Container`).

* **`SplFileInfoTolerantReturnTypeExtension`** - `$splFileInfo->getRealPath()` returns
  `string` instead of `string|false`, as Symfony Finder only yields existing files.

* **`NativeFunctionReturnTypeExtension`** - `getcwd()`, `dirname()` and `realpath()` return
  `string` instead of `string|false`.

<br>

## 7. Doctrine Collection Rules

These rules enforce explicit `Collection` typing and generics on Doctrine to-many
associations. They are enabled by default, toggle them with the `collections` parameter:

```yaml
parameters:
    symplify:
        collections: false
```

<br>

### CollectionGetterMustReturnCollectionRule

A getter that returns a to-many Doctrine association (`#[OneToMany]`/`#[ManyToMany]` property) must declare a `Collection` return type, so call sites know they get a collection, not a single entity:

```php
#[OneToMany]
private $items;

public function getItems()
{
    return $this->items;
}
```

:x:

<br>

```php
#[OneToMany]
private $items;

public function getItems(): Collection
{
    return $this->items;
}
```

:+1:

<br>

### CollectionReturnMustHaveGenericDocblockRule

A method typed `: Collection` must declare a generic docblock, so the value type is known:

```php
public function getItems(): Collection
{
}
```

:x:

<br>

```php
/**
 * @return Collection<int, Item>
 */
public function getItems(): Collection
{
}
```

:+1:

<br>

### CollectionParamMustHaveGenericDocblockRule

A parameter typed `Collection` must declare a generic `@param` docblock:

```php
public function setItems(Collection $items): void
{
}
```

:x:

<br>

```php
/**
 * @param Collection<int, Item> $items
 */
public function setItems(Collection $items): void
{
}
```

:+1:

<br>

### CollectionPropertyMustHaveGenericDocblockRule

A property typed `Collection` must declare a generic `@var` docblock:

```php
private Collection $items;
```

:x:

<br>

```php
/**
 * @var Collection<int, Item>
 */
private Collection $items;
```

:+1:

<br>

Happy coding!
