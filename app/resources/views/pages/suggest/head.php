<?php

use App\Framework\View\HtmlEscaper;

/**
 * @var array{
 *      canonical: string,
 * } $p
 */

$e = fn (mixed $value): string => HtmlEscaper::html($value);
?>
    <title>Suggest a feature</title>
    <link rel="canonical" href="<?= $e($p['canonical']) ?>" />