<?php

declare(strict_types=1);

namespace App\Framework\Routing;

use App\CachedTexts\CachedTexts;
use App\Framework\Http\HttpMethod;
use App\Framework\Http\Request;
use App\Framework\Routing\Attributes\Route;
use App\Framework\Support\StandardTypes;
use ReflectionAttribute;
use ReflectionClass;

/**
 * Handles HTTP routing by resolving paths to controller methods using attributes.
 *
 * Builds a `routes` tree from scanning controller classes for #[Route] attributes, and directs
 * incoming requests to the correct `action` (controller and method).
 *
 * Currently the `routes` tree is an array without objects. This increases the development complexity
 * (especially concerning recursive type checking), but reduces the time to read from cache on each
 * request. If the complexity becomes unmanageable, we can introduce a Segment class.
 *
 * @phpstan-import-type NonNegInt from StandardTypes
 * @phpstan-import-type Actionable from ActionExecutor
 *
 * @phpstan-type RouteSegment array{
 *      name?: string,
 *      seg: array<string, array{
 *          name?: string,
 *          seg?: array<string, mixed>,
 *          par?: mixed,
 *          get?: NonNegInt,
 *          post?: NonNegInt,
 *          put?: NonNegInt,
 *          patch?: NonNegInt,
 *          delete?: NonNegInt,
 *          options?: NonNegInt,
 *          head?: NonNegInt,
 *      }>,
 *      par?: array{
 *          name: string,
 *          seg?: array<string, mixed>,
 *          par?: mixed,
 *          get?: NonNegInt,
 *          post?: NonNegInt,
 *          put?: NonNegInt,
 *          patch?: NonNegInt,
 *          delete?: NonNegInt,
 *          options?: NonNegInt,
 *          head?: NonNegInt,
 *      },
 *      get?: NonNegInt,
 *      post?: NonNegInt,
 *      put?: NonNegInt,
 *      patch?: NonNegInt,
 *      delete?: NonNegInt,
 *      options?: NonNegInt,
 *      head?: NonNegInt,
 * }
 *
 * @phpstan-type RouteParameter array{
 *      name: string,
 *      seg: array<string, array{
 *          seg?: array<string, mixed>,
 *          par?: mixed,
 *          get?: NonNegInt,
 *          post?: NonNegInt,
 *          put?: NonNegInt,
 *          patch?: NonNegInt,
 *          delete?: NonNegInt,
 *          options?: NonNegInt,
 *          head?: NonNegInt,
 *      }>,
 *      par?: array{
 *          name: string,
 *          seg?: array<string, mixed>,
 *          par?: mixed,
 *          get?: NonNegInt,
 *          post?: NonNegInt,
 *          put?: NonNegInt,
 *          patch?: NonNegInt,
 *          delete?: NonNegInt,
 *          options?: NonNegInt,
 *          head?: NonNegInt,
 *      },
 *      get?: NonNegInt,
 *      post?: NonNegInt,
 *      put?: NonNegInt,
 *      patch?: NonNegInt,
 *      delete?: NonNegInt,
 *      options?: NonNegInt,
 *      head?: NonNegInt,
 * }
 *
 * @phpstan-type RouteMatch array{
 *      action: NonNegInt,
 *      parameters: array<string, string>
 * }
 *
 * @phpstan-type ControllerAction array{
 *      class: class-string,
 *      method: non-empty-string
 * }
 */

final class RouteRegistry
{
    private const string CACHE_KEY_ROUTES  = 'routerRoutes';

    private const string CACHE_KEY_ACTIONS = 'routerControllerActions';

    /**
     * Parameter name must be a colon followed by a valid PHP variable name
     *
     * :            Colon
     * [A-Za-z_]    One alphabetic or underscore
     * [A-Za-z0-9_] Zero or more alpha-number or underscore
     */
    private const string PARAMETER_ALLOWED = ':[A-Za-z_][A-Za-z0-9_]*';

    /**
     * Segment name must be alpha-numeric or . _ ~ -
     *
     * A-Za-z0-9    Alpha-numeric
     * ._~-         Literals
     * +            One or more such characters
     */
    private const string SEGMENT_ALLOWED = '[A-Za-z0-9._~-]+';

    private const int CACHE_SECONDS = 31_536_000; // 1 year

    /** @var RouteSegment */
    private array $routes = ['seg' => []];

    /** @var list<ControllerAction> */
    private array $actions = [];

    public function __construct(
        private readonly CachedTexts $cachedTexts,
    ) {
    }

    /**
     * @return Actionable
     */
    public function resolve(Request $request): array
    {
        $segments = explode('/', $request->path());

        if ($segments[0] !== '') {
            throw new RouteNotFoundException();
        }

        array_shift($segments);

        if ($segments === []) {
            throw new RouteNotFoundException();
        }

        $match = self::resolveRecursive(
            segments: $segments,
            routes: $this->routes,
            httpMethod: $request->method,
            parameters: [],
        );

        if ($match === null) {
            throw new RouteNotFoundException();
        }

        return [...$this->actions[$match['action']], 'parameters' => $match['parameters']]; // @phpstan-ignore return.type (parameter names are non-empty by PARAMETER_ALLOWED; PHPStan loses this through the recursive routes tree)
    }

    /**
     * @param list<class-string> $controllers
     */
    public function start(array $controllers): void
    {
        $routesCache = $this->cachedTexts->find(self::CACHE_KEY_ROUTES);
        $actionsCache = $this->cachedTexts->find(self::CACHE_KEY_ACTIONS);

        if (is_string($routesCache) && is_string($actionsCache)) {
            $routesCache = json_decode(
                json: $routesCache,
                associative: true,
                flags: 0,
            );
            $actionsCache = json_decode(
                json: $actionsCache,
                associative: true,
                flags: 0,
            );

            if (is_array($routesCache) && is_array($actionsCache)) {
                /** @var RouteSegment $routesCache */
                /** @var list<ControllerAction> $actionsCache */

                $this->routes = $routesCache;
                $this->actions = $actionsCache;
                return;
            }
        }

        // Failed to retrieve `routes` and `actions` from cache
        $this->registerFromAttributes($controllers);
    }

    /**
     * The routes with one more.
     *
     * @param non-empty-list<string> $segments
     * @param NonNegInt $actionIndex
     * @param RouteSegment $routes
     * @return RouteSegment
     */
    private static function withRoute(array $segments, HttpMethod $httpMethod, int $actionIndex, array $routes): array
    {
        return self::isSegmentParameter($segments[0])
            ? self::withParameter(
                segments: $segments,
                httpMethod: $httpMethod,
                actionIndex: $actionIndex,
                routes: $routes,
            )
            : self::withSegment(
                segments: $segments,
                httpMethod: $httpMethod,
                actionIndex: $actionIndex,
                routes: $routes,
            );
    }

    /**
     * @param non-empty-list<string> $segments
     * @param NonNegInt $actionIndex
     * @param RouteSegment $routes
     * @return RouteSegment
     */
    private static function withParameter(array $segments, HttpMethod $httpMethod, int $actionIndex, array $routes): array
    {
        $parameterName = substr(string: $segments[0], offset: 1);
        $par = $routes['par'] ?? ['name' => $parameterName];

        // If multiple routes reference the same parameter, they must must use the same parameter name
        if ($par['name'] !== $parameterName) {
            throw new RouteConflictException();
        }

        $changed = $routes;
        $changed['par'] = self::withRest(
            segments: array_slice(
                array: $segments,
                offset: 1,
                preserve_keys: false,
            ),
            httpMethod: $httpMethod,
            actionIndex: $actionIndex,
            routes: $par,
        );

        return $changed; // @phpstan-ignore return.type (the recursive routes tree is untyped below one level; see class docblock)
    }

    /**
     * @param non-empty-list<string> $segments
     * @param NonNegInt $actionIndex
     * @param RouteSegment $routes
     * @return RouteSegment
     */
    private static function withSegment(array $segments, HttpMethod $httpMethod, int $actionIndex, array $routes): array
    {
        $changed = $routes;
        $changed['seg'][$segments[0]] = self::withRest(
            segments: array_slice(
                array: $segments,
                offset: 1,
                preserve_keys: false,
            ),
            httpMethod: $httpMethod,
            actionIndex: $actionIndex,
            routes: $routes['seg'][$segments[0]] ?? [],
        );

        return $changed; // @phpstan-ignore return.type (the recursive routes tree is untyped below one level; see class docblock)
    }

    /**
     * A segment or parameter with the rest of a route below it, or, where the route ends there, linked to its action.
     *
     * @param list<string> $segments
     * @param NonNegInt $actionIndex
     * @param array<string, mixed> $routes
     * @return array<string, mixed>
     */
    private static function withRest(array $segments, HttpMethod $httpMethod, int $actionIndex, array $routes): array
    {
        if ($segments !== []) {
            return self::withRoute(
                segments: $segments,
                httpMethod: $httpMethod,
                actionIndex: $actionIndex,
                routes: $routes, // @phpstan-ignore argument.type (the recursive routes tree is untyped below one level; see class docblock)
            );
        }

        // Don't allow multiple routes to end at the same route and method
        if (isset($routes[$httpMethod->value])) {
            throw new RouteConflictException();
        }

        return [...$routes, $httpMethod->value => $actionIndex];
    }

    /**
     * @param non-empty-list<string> $segments
     * @param RouteSegment $routes
     * @param array<string, string> $parameters
     * @return ?RouteMatch
     */
    private static function resolveRecursive(array $segments, array $routes, HttpMethod $httpMethod, array $parameters): ?array
    {
        // If it's a valid segment name, resolve it
        if (isset($routes['seg'][$segments[0]])) {
            return self::resolveSegment(
                segments: $segments,
                routes: $routes,
                httpMethod: $httpMethod,
                parameters: $parameters,
            );
        }

        // Otherwise, if there is a parameter, set it and resolve it
        if (isset($routes['par'])) {
            /** @var RouteParameter */
            $par = $routes['par'];

            return self::resolveParameter(
                segments: $segments,
                par: $par,
                httpMethod: $httpMethod,
                parameters: $parameters,
            );
        }

        // Otherwise, respond 404
        return null;
    }

    /**
     * @param non-empty-list<string> $segments
     * @param RouteSegment $routes
     * @param array<string, string> $parameters
     * @return ?RouteMatch
     */
    private static function resolveSegment(array $segments, array $routes, HttpMethod $httpMethod, array $parameters): ?array
    {
        /** @var RouteSegment */
        $segment = $routes['seg'][$segments[0]];
        $rest = array_slice(
            array: $segments,
            offset: 1,
            preserve_keys: false,
        );

        // If there are more segments, continue processing recursively
        if ($rest !== []) {
            return self::resolveRecursive(
                segments: $rest,
                routes: $segment,
                httpMethod: $httpMethod,
                parameters: $parameters,
            );
        }

        // Otherwise, if the method maps to an action, return it
        if (isset($segment[$httpMethod->value])) {
            return ['action' => $segment[$httpMethod->value], 'parameters' => $parameters];
        }

        // Otherwise, if there is a parameter and the method maps to an action, treat it as though the user left the parameter blank
        if (isset($segment['par'][$httpMethod->value])) {
            return ['action' => $segment['par'][$httpMethod->value], 'parameters' => [...$parameters, $segment['par']['name'] => '']];
        }

        // Failed to find a matching action, so respond 404
        return null;
    }

    /**
     * @param non-empty-list<string> $segments
     * @param RouteParameter $par
     * @param array<string, string> $parameters
     * @return ?RouteMatch
     */
    private static function resolveParameter(array $segments, array $par, HttpMethod $httpMethod, array $parameters): ?array
    {
        $withThis = [...$parameters, $par['name'] => $segments[0]];
        $rest = array_slice(
            array: $segments,
            offset: 1,
            preserve_keys: false,
        );

        // If there are more segments, continue processing recursively
        if ($rest !== []) {
            return self::resolveRecursive(
                segments: $rest,
                routes: $par,
                httpMethod: $httpMethod,
                parameters: $withThis,
            );
        }

        // Failed to find a matching action, so respond 404
        return isset($par[$httpMethod->value])
            ? ['action' => $par[$httpMethod->value], 'parameters' => $withThis]
            : null;
    }

    private static function isSegmentParameter(string $segment): bool
    {
        return str_starts_with($segment, ':');
    }

    /**
     * @param list<class-string> $controllers
     */
    private function registerFromAttributes(array $controllers): void
    {
        $routes = ['seg' => []];
        $actions = [];

        foreach ($controllers as $controller) {
            $reflectionClass = new ReflectionClass($controller);

            foreach ($reflectionClass->getMethods() as $method) {
                $routeAttributes = $method->getAttributes(Route::class, ReflectionAttribute::IS_INSTANCEOF);

                if ($routeAttributes !== []) {
                    $actions[] = ['class' => $controller, 'method' => $method->getName()];
                    $actionIndex = count($actions) - 1;

                    foreach ($routeAttributes as $routeAttribute) {
                        $route = $routeAttribute->newInstance();

                        $routes = $this->withNewRoute(
                            route: $route->path,
                            httpMethod: $route->method,
                            actionIndex: $actionIndex,
                            routes: $routes,
                        );
                    }
                }
            }
        }

        $this->routes = $routes;
        $this->actions = $actions;

        $this->cachedTexts->keep(
            key: self::CACHE_KEY_ROUTES,
            text: json_encode($routes, JSON_THROW_ON_ERROR),
            seconds: self::CACHE_SECONDS,
        );
        $this->cachedTexts->keep(
            key: self::CACHE_KEY_ACTIONS,
            text: json_encode($actions, JSON_THROW_ON_ERROR),
            seconds: self::CACHE_SECONDS,
        );
    }

    /**
     * @param non-empty-string $route
     * @param NonNegInt $actionIndex
     * @param RouteSegment $routes
     * @return RouteSegment
     */
    private function withNewRoute(string $route, HttpMethod $httpMethod, int $actionIndex, array $routes): array
    {
        $segments = explode('/', $route);

        // Must start with a forward slash
        if ($segments[0] !== '') {
            throw new RouteNotValidException();
        }

        array_shift($segments);

        if ($segments === []) {
            throw new RouteNotValidException();
        }

        foreach ($segments as $segment) {
            if (preg_match('/^(' . self::PARAMETER_ALLOWED . '|' . self::SEGMENT_ALLOWED . ')\z/', $segment) !== 1 && $segments !== ['']) {
                // Empty string fails       -> Can't have double slashes in route; can't end with a slash
                //                          -> But allow a single empty-string segment
                // Single colon ":" fails   -> Parameters must have names

                throw new RouteNotValidException();
            }
        }

        return self::withRoute(
            segments: $segments,
            httpMethod: $httpMethod,
            actionIndex: $actionIndex,
            routes: $routes,
        );
    }
}
