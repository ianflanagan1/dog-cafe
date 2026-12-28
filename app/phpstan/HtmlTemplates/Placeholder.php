<?php

declare(strict_types=1);

namespace PhpStanRules\HtmlTemplates;

final readonly class Placeholder
{
    public function __construct(
        public string $name,
        public Position $position,
    ) {
    }
}
