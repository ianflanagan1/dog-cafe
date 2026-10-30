<?php

declare(strict_types=1);

namespace App\Framework\Routing\Attributes;

use App\Framework\Http\HttpMethod;

/**
 * The base of the route attributes (Get, Post, Put, Delete), which the route registry finds by this class
 */
abstract readonly class Route
{
    /**
     * @param non-empty-string $path
     * @param HttpMethod $method
     */
    public function __construct(
        public string $path,
        public HttpMethod $method,
    ) {
    }
}
