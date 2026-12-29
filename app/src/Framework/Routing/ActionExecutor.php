<?php

declare(strict_types=1);

namespace App\Framework\Routing;

use App\Framework\Container\Container;
use App\Framework\Http\Response;

/**
 * @phpstan-type Actionable array{
 *      class: class-string,
 *      method: non-empty-string,
 *      parameters: array<non-empty-string, string>
 * }
 */
final readonly class ActionExecutor
{
    public function __construct(private Container $container)
    {
    }

    /**
     * @param Actionable $actionable
     */
    public function handle(array $actionable): Response
    {
        /** @var Response */
        $response = $this->container->call(
            class: $actionable['class'],
            method: $actionable['method'],
            provided: $actionable['parameters'],
        );

        return $response;
    }
}
