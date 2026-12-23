<?php

declare(strict_types=1);

namespace Symplify\PHPStanRules\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleError;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<FileNode>
 *
 * @see \Symplify\PHPStanRules\Tests\Rules\NoAdjacentCodeCoverageIgnoreRule\NoAdjacentCodeCoverageIgnoreRuleTest
 */
final class NoAdjacentCodeCoverageIgnoreRule implements Rule
{
    /**
     * @api used in tests
     * @var string
     */
    public const ERROR_MESSAGE = '"@codeCoverageIgnoreEnd" followed right by "@codeCoverageIgnoreStart" is useless, remove both';

    /**
     * @var string
     */
    private const ADJACENT_REGEX = '#@codeCoverageIgnoreEnd\b[^\n]*\n\s*(?://|/\*+|\#)\s*@codeCoverageIgnoreStart\b#';

    public function getNodeType(): string
    {
        return FileNode::class;
    }

    /**
     * @param FileNode $node
     * @return array<RuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $fileContents = file_get_contents($scope->getFile());
        if ($fileContents === false || ! str_contains($fileContents, '@codeCoverageIgnoreEnd')) {
            return [];
        }

        preg_match_all(self::ADJACENT_REGEX, $fileContents, $matches, PREG_OFFSET_CAPTURE);

        $ruleErrors = [];
        foreach ($matches[0] as [, $offset]) {
            $ruleErrors[] = RuleErrorBuilder::message(self::ERROR_MESSAGE)
                ->identifier('symplify.noAdjacentCodeCoverageIgnore')
                ->line(substr_count($fileContents, "\n", 0, $offset) + 1)
                ->build();
        }

        return $ruleErrors;
    }
}
