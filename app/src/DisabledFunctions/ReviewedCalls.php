<?php

declare(strict_types=1);

namespace App\DisabledFunctions;

use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * Production vendor calls to functions that production disables, reviewed as unreachable from this app.
 *
 * They stay disabled: if one of these paths ever runs, it throws "Call to undefined function" rather than executing.
 */
final readonly class ReviewedCalls
{
    private function __construct()
    {
    }

    /**
     * @return ImmutableList<ReviewedCall>
     */
    public static function all(): ImmutableList
    {
        return ImmutableList::fromArray([
            // FileWriter: creates a file only if none is there. The app reads files through LocalFiles and writes none
            ReviewedCall::of('ianflanagan1/php-files', 'link'),
            // RetryableHttpClient: picks one of several base_uri hosts. async-aws requests full endpoint URLs and sets
            // no base_uri
            ReviewedCall::of('symfony/http-client', 'array_rand'),
            // Test\HttpClientTestCase: a base class for testing HTTP clients, never loaded by the app
            ReviewedCall::of('symfony/http-client-contracts', 'putenv'),
        ]);
    }
}
