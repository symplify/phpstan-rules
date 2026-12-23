<?php

namespace Symplify\PHPStanRules\Tests\Rules\NoAdjacentCodeCoverageIgnoreRule\Fixture;

final class SkipCodeBetween
{
    public function run(array $data): array
    {
        // @codeCoverageIgnoreStart
        $data[] = 'first';
        // @codeCoverageIgnoreEnd
        $data[] = 'covered';
        // @codeCoverageIgnoreStart
        $data[] = 'second';
        // @codeCoverageIgnoreEnd

        return $data;
    }
}
