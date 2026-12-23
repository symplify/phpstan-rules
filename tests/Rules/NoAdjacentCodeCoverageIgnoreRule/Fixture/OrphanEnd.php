<?php

namespace Symplify\PHPStanRules\Tests\Rules\NoAdjacentCodeCoverageIgnoreRule\Fixture;

final class OrphanEnd
{
    public function run(): int
    {
        try {
            $count = 100;
            // @codeCoverageIgnoreEnd
            // @codeCoverageIgnoreStart
        } catch (\Throwable) {
            $count = 0;
        }
        // @codeCoverageIgnoreEnd

        return $count;
    }
}
