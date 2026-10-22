<?php

use App\Framework\View\HtmlEscaper;

/**
 * @var array{
 *      canonical: string,
 *      status: int<1, max>,
 * } $p
 */

$e = fn (mixed $value): string => HtmlEscaper::html($value);
?>
    <title><?= $e($p['status']) ?></title>
    <link rel="canonical" href="<?= $e($p['canonical']) ?>" />