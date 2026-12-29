<?php

declare(strict_types=1);

namespace App;

use App\Framework\Container\Container;
use App\Framework\Http\Request;
use App\Framework\Http\Response;
use App\Framework\Routing\Router;
use App\Framework\Session\VisitorSession;
use IanFlanagan\PhpHttpServer\Cookie;

final readonly class App
{
    public function __construct(private Container $container)
    {
    }

    public function run(): void
    {
        $request = Request::fromGlobals();
        $this->container->set(Request::class, $request);

        /** @var Router */
        $router = $this->container->get(Router::class);

        $response = $router->resolve($request);

        /** @var VisitorSession */
        $visitorSession = $this->container->get(VisitorSession::class);
        $cookie = $visitorSession->cookie;

        $this->send($cookie instanceof Cookie ? $response->withCookie($cookie) : $response);
    }

    /**
     * The only place the response status, headers and body are output.
     */
    private function send(Response $response): void
    {
        http_response_code($response->status);

        foreach ($response->headers as $name => $header) {
            header(header: $name . ': ' . $header, replace: true);
        }

        foreach ($response->cookies as $cookie) {
            header(header: 'set-cookie: ' . $cookie->text, replace: false);
        }

        echo $response->body;
    }
}
