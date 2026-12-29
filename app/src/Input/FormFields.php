<?php

declare(strict_types=1);

namespace App\Input;

use IanFlanagan\PhpHttpServer\RequestFields;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpResultType\Success;

/**
 * The fields of a form that a request sends.
 */
final readonly class FormFields
{
    private function __construct()
    {
    }

    /**
     * The fields of the request's form. None when its body is no url-encoded form.
     */
    public static function in(WebRequest $webRequest): RequestFields
    {
        $result = $webRequest->form();

        return $result instanceof Success ? $result->value : RequestFields::fromUrlEncoded('');
    }
}
