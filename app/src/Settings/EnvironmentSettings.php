<?php

declare(strict_types=1);

namespace App\Settings;

use IanFlanagan\PhpEnvironment\Environment;
use IanFlanagan\PhpResultType\Success;
use RuntimeException;

/**
 * The settings of the process, for its entrypoint, which reads them once and passes them on.
 */
final readonly class EnvironmentSettings
{
    public function __construct(private Environment $environment)
    {
    }

    public function read(): Settings
    {
        $texts = [];

        foreach (Variable::cases() as $variable) {
            $text = $this->environment->variable($variable->value);

            if ($text !== null) {
                $texts[$variable->value] = $text;
            }
        }

        $result = Settings::parse($texts);

        return $result instanceof Success
            ? $result->value
            : throw new RuntimeException($result->error->value);
    }
}
