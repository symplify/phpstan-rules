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
     * @api used in tests
     * @var string
     */
    public const ORPHAN_END_ERROR_MESSAGE = '"@codeCoverageIgnoreEnd" without previous "@codeCoverageIgnoreStart" is useless, remove it';

    /**
     * @var string
     */
    private const MARKER_REGEX = '#@codeCoverageIgnore(Start|End)\b#';

    /**
     * @var string
     */
    private const ADJACENT_START_REGEX = '#\A[^\n]*\n\s*(?://|/\*+|\#)\s*\z#';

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

        preg_match_all(self::MARKER_REGEX, $fileContents, $matches, PREG_OFFSET_CAPTURE);

        $ruleErrors = [];
        $isIgnoreOpen = false;

        foreach ($matches[1] as $key => [$markerType, $offset]) {
            if ($markerType === 'Start') {
                $isIgnoreOpen = true;
                continue;
            }

            $line = substr_count($fileContents, "\n", 0, $offset) + 1;

            if (! $isIgnoreOpen) {
                $ruleErrors[] = $this->createRuleError(self::ORPHAN_END_ERROR_MESSAGE, $line);
                continue;
            }

            $isIgnoreOpen = false;

            $nextMarker = $matches[0][$key + 1] ?? null;
            if ($nextMarker === null || $matches[1][$key + 1][0] !== 'Start') {
                continue;
            }

            $endOffset = $matches[0][$key][1] + strlen($matches[0][$key][0]);
            $between = substr($fileContents, $endOffset, $nextMarker[1] - $endOffset);

            if (preg_match(self::ADJACENT_START_REGEX, $between) === 1) {
                $ruleErrors[] = $this->createRuleError(self::ERROR_MESSAGE, $line);
            }
        }

        return $ruleErrors;
    }

    private function createRuleError(string $message, int $line): RuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier('symplify.noAdjacentCodeCoverageIgnore')
            ->line($line)
            ->build();
    }
}
