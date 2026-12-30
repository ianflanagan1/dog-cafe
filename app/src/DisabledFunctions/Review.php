<?php

declare(strict_types=1);

namespace App\DisabledFunctions;

use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * Compares the calls found with those reviewed.
 */
final readonly class Review
{
    private function __construct()
    {
    }

    /**
     * What is wrong, each as text for a developer: each function a package calls without a review, with where, and each
     * review of a call that is gone.
     *
     * @param ImmutableList<FunctionCall> $calls
     * @param ImmutableList<ReviewedCall> $reviewed
     * @return ImmutableList<string>
     */
    public static function problems(ImmutableList $calls, ImmutableList $reviewed): ImmutableList
    {
        $places = [];

        foreach ($calls->items as $item) {
            if (!$reviewed->some(static fn (ReviewedCall $reviewedCall): bool => self::covers($reviewedCall, $item))) {
                $heading = "{$item->package} calls {$item->function}(), which production disables:";
                $places[$heading] = ($places[$heading] ?? '') . "\n    {$item->file}:{$item->line}";
            }
        }

        $problems = [];

        foreach ($places as $heading => $place) {
            $problems[] = $heading . $place;
        }

        $stale = $reviewed
            ->filter(
                static fn (ReviewedCall $reviewedCall): bool => !$calls->some(
                    static fn (FunctionCall $functionCall): bool => self::covers($reviewedCall, $functionCall),
                ),
            )
            ->map(
                static fn (ReviewedCall $reviewedCall): string => "{$reviewedCall->package} no longer calls {$reviewedCall->function}() (or isn't installed): remove it from ReviewedCalls",
            );

        return ImmutableList::fromArray($problems)->concat($stale);
    }

    private static function covers(ReviewedCall $reviewedCall, FunctionCall $functionCall): bool
    {
        return $reviewedCall->package === $functionCall->package && $reviewedCall->function === $functionCall->function;
    }
}
