<?php

namespace App\Services;

use Oushodh\Client;
use Oushodh\ErrorCode;
use Oushodh\Exception\RateLimitException;

/** The SDK's client for a page someone is waiting for: a pause longer than 5 seconds becomes an error. */
class PageClient extends Client
{
    protected function sleep(int $milliseconds): void
    {
        if ($milliseconds > 5000) {
            throw new RateLimitException('The wait is too long for a page.', ErrorCode::RateLimited, intdiv($milliseconds, 1000));
        }

        parent::sleep($milliseconds);
    }
}
