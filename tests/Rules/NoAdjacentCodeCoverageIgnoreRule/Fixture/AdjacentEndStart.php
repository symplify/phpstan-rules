<?php

namespace Symplify\PHPStanRules\Tests\Rules\NoAdjacentCodeCoverageIgnoreRule\Fixture;

final class AdjacentEndStart
{
    public function run(array $data): array
    {
        // @codeCoverageIgnoreStart
        $data[] = 'first';
        // @codeCoverageIgnoreEnd
        // @codeCoverageIgnoreStart
        $data[] = 'second';
        // @codeCoverageIgnoreEnd

        return $data;
    }
}
