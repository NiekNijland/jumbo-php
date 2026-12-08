<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests;

use Closure;
use NiekNijland\Jumbo\Exception\JumboException;
use NiekNijland\Jumbo\Exception\Reason;

trait JumboAssertions
{
    /**
     * Runs the callback, expects a JumboException with the given reason and returns it for further assertions.
     */
    private function assertJumboError(Reason $reason, Closure $callback): JumboException
    {
        try {
            $callback();
        } catch (JumboException $exception) {
            $this->assertSame($reason, $exception->reason, $exception->getMessage());

            return $exception;
        }

        $this->fail('Expected JumboException with reason '.$reason->value.'.');
    }
}
