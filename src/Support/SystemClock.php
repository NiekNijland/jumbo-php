<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Support;

final class SystemClock implements ClockInterface
{
    public function now(): int
    {
        return time();
    }

    public function nowMilliseconds(): int
    {
        return intdiv(hrtime(true), 1_000_000);
    }

    public function sleepMilliseconds(int $milliseconds): void
    {
        if ($milliseconds <= 0) {
            return;
        }

        usleep($milliseconds * 1000);
    }
}
