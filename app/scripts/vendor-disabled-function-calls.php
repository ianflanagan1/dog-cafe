<?php

declare(strict_types=1);

/**
 * Production vendor calls to functions that production disables, reviewed as unreachable from this app.
 *
 * They stay disabled: if one of these paths ever runs, it throws "Call to undefined function" rather than executing.
 * Checked by check-vendor-disabled-functions.php, which fails on a new call and on an entry that no longer matches.
 *
 * @return array<string, array<string, non-empty-string>> Package => function => why it can't run here
 */
return [
    'ianflanagan1/php-files' => [
        'link'                  => 'FileWriter: creates a file only if none is there; the app reads files through LocalFiles and writes none',
    ],
    'symfony/http-client' => [
        'array_rand'            => 'RetryableHttpClient: picks one of several base_uri hosts; async-aws requests full endpoint URLs and sets no base_uri',
    ],
    'symfony/http-client-contracts' => [
        'putenv'                => 'Test\HttpClientTestCase: a base class for testing HTTP clients, never loaded by the app',
    ],
];
