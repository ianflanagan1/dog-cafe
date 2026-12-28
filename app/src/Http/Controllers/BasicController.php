<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Http\Controller;
use App\Framework\Http\Response;
use App\Framework\Routing\Attributes\Get;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;

final readonly class BasicController extends Controller
{
    #[Get(path: '/docs')]
    /**
     * Redirect to external documentation.
     */
    public function docs(): Response
    {
        return Response::redirect(
            status: 301,
            url: SafeUrl::fromLiteral(
                'https://guiltless-pheasant-a99.notion.site/URLS-5bb81775fcbd4fbdac1910142f785f9f',
            ),
        );
    }
}
