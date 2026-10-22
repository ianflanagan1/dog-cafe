<?php

use App\Framework\View\HtmlEscaper;

/**
 * @var array{
 *      canonical: string,
 *      name: string,
 * } $p
 */

$e = fn (mixed $value): string => HtmlEscaper::html($value);
?>
    <title><?= $e($p['name']) ?> - Dog Cafe</title>
    <link rel="canonical" href="<?= $e($p['canonical']) ?>" />