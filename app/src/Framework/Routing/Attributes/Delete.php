<?php

declare(strict_types=1);

namespace App\Framework\Routing\Attributes;

use App\Framework\Http\HttpMethod;
use Attribute;

#[Attribute(flags: Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class Delete extends Route
{
    /**
     * @param non-empty-string $path
     */
    public function __construct(string $path)
    {
        parent::__construct($path, HttpMethod::DELETE);
    }
}
