<?php

use App\Framework\View\HtmlEscaper;
use App\Http\DTOs\ListPageUrls;

/**
 * @var array{
 *      urls: ListPageUrls,
 *      pageTitle: string,
 * } $p
 */

$e = fn ($value): mixed => HtmlEscaper::html($value);
?>
    <title><?= $e($p['pageTitle']) ?></title>
  <?= $p['urls']->prevPageUrl ? '<link rel="prev" href="' . $e($p['urls']->prevPageUrl) . '"/>' . "\n" : '' ?>
  <?= $p['urls']->nextPageUrl ? '<link rel="next" href="' . $e($p['urls']->nextPageUrl) . '"/>' . "\n" : '' ?>
    <link rel="canonical" href="<?= $e($p['urls']->canonical) ?>" />