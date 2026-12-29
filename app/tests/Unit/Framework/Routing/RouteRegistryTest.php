<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Routing;

use App\Framework\Http\HttpMethod;
use App\Framework\Http\Request;
use App\Framework\Routing\ActionExecutor;
use App\Framework\Routing\RouteConflictException;
use App\Framework\Routing\RouteNotFoundException;
use App\Framework\Routing\RouteNotValidException;
use App\Framework\Routing\RouteRegistry;
use Exception;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use Tests\Fixtures\Routing\LongRouteController;
use Tests\Fixtures\Routing\ParameterRouteMethodWithMultipleRoutesController;
use Tests\Fixtures\Routing\SegmentRouteMethodWithMultipleRoutesController;
use Tests\Fixtures\Routing\SingleMethodWithMultipleMethodsController;
use Tests\PrivateConstant;

/**
 * @phpstan-import-type Actionable from ActionExecutor
 * @phpstan-import-type ControllerAction from RouteRegistry
 */
#[AllowMockObjectsWithoutExpectations]
final class RouteRegistryTest extends TestCase
{
    private RouteRegistry $routeRegistry;

    private MockObject&CacheInterface $cacheMock;

    private string $CACHE_KEY_ROUTES;

    private string $CACHE_KEY_ACTIONS;

    #[Override]
    protected function setUp(): void
    {
        $this->cacheMock = $this->createMock(CacheInterface::class);
        $this->routeRegistry = new RouteRegistry($this->cacheMock);

        $routesKey = PrivateConstant::value(RouteRegistry::class, 'CACHE_KEY_ROUTES');
        $actionsKey = PrivateConstant::value(RouteRegistry::class, 'CACHE_KEY_ACTIONS');
        $this->assertIsString($routesKey);
        $this->assertIsString($actionsKey);

        $this->CACHE_KEY_ROUTES = $routesKey;
        $this->CACHE_KEY_ACTIONS = $actionsKey;
    }

    /**
     * @return Iterator<non-empty-string, array<non-empty-string>>
     */
    public static function cases_to_test_registering_invalid_route_throws(): Iterator
    {
        yield 'Trailing slash (segment)' => ['/abc/def/'];
        yield 'Trailing slash (parameter)' => ['/abc/:def/'];
        yield 'No leading slash (one segment)' => ['abc'];
        yield 'No leading slash (two segments)' => ['abc/def'];
        yield 'No leading slash (one parameter)' => [':abc'];
        yield 'No leading slash (two parameters)' => [':abc/:def'];
        yield 'No leading slash (mixed 1)' => [':abc/def'];
        yield 'No leading slash (mixed 2)' => ['abc/:def'];
        yield 'Double slash (only)' => ['//'];
        yield 'Double slash (at start)' => ['//abc'];
        yield 'Double slash (midway)' => ['/abc//def'];
        yield 'Double slash (at end)' => ['/abc/def//'];
    }

    /**
     * @return Iterator<non-empty-string, array<non-empty-string>>
     */
    public static function cases_to_test_registering_route_with_invalid_segment_name_throws(): Iterator
    {
        yield 'Parameter with no name' => [':'];
        yield 'Parameter stating with a number' => [':2foo'];
        yield 'Parameter with a dash' => [':foo-bar'];
        yield 'Parameter with an asterisk' => [':foo*bar'];
        yield 'Parameter with a tilde' => [':foo~bar'];
        yield 'Parameter with a dot' => [':foo.bar'];
        yield 'Parameter with a bracket' => [':foo(bar'];
        yield 'Parameter with a comma' => [':foo,bar'];
        yield 'Parameter with a colon (midway)' => [':foo:bar'];
        yield 'Parameter with a plus sign' => [':foo+bar'];
        yield 'Parameter with a percent sign' => [':foo%bar'];
        yield 'Parameter with a at sign' => [':foo@bar'];
        yield 'Parameter with a equals sign' => [':foo=bar'];
        yield 'Parameter with a back slash' => [':foo\bar'];
        yield 'Segment with a bracket' => ['foo(bar'];
        yield 'Segment with a comma' => ['foo,bar'];
        yield 'Segment with a colon (midway)' => ['foo:bar'];
        yield 'Segment with a plus sign' => ['foo+bar'];
        yield 'Segment with a percent sign' => ['foo%bar'];
        yield 'Segment with a at sign' => ['foo@bar'];
        yield 'Segment with a equals sign' => ['foo=bar'];
        yield 'Segment with a back slash' => ['foo\bar'];
        yield 'Segment with a newline (at end)' => ["foo\n"];
    }

    /**
     * @return Iterator<non-empty-string, array<non-empty-string>>
     */
    public static function cases_to_test_registering_conflicting_routes_throws(): Iterator
    {
        yield 'Conflicting parameter (at start)' => ['/:abc'];
        yield 'Conflicting parameter (midway)' => ['/abc/:def/ghi'];
        yield 'Conflicting parameter (at end)' => ['/abc/def/:ghi'];
        yield 'Conflicting segment routes (single)' => ['/abc'];
        yield 'Conflicting segment routes (double)' => ['/abc/def'];
    }

    /**
     * @return Iterator<non-empty-string, array{controllers: list<class-string>, routes: array<mixed>, actions: list<ControllerAction>, routesToResolve: list<array{uri: non-empty-string, method: HttpMethod, expected: (Actionable|Exception)}>}>
     */
    public static function cases_to_test_valid_routes(): Iterator
    {
        // #[Get('/abc')]
        // #[Post('/abc')]
        // #[Delete('/abc')]
        yield 'Same route with different methods' => [
            'controllers' => [SingleMethodWithMultipleMethodsController::class],
            'routes' => [
                'seg' => [
                    'abc' => [
                        'get' => 0,
                        'post' => 1,
                        'delete' => 2,
                    ],
                ],
            ],
            'actions' => [
                ['class' => SingleMethodWithMultipleMethodsController::class, 'method' => 'get'],
                ['class' => SingleMethodWithMultipleMethodsController::class, 'method' => 'post'],
                ['class' => SingleMethodWithMultipleMethodsController::class, 'method' => 'delete'],
            ],
            'routesToResolve' => [
                [
                    'uri' => '/abc',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => SingleMethodWithMultipleMethodsController::class,
                        'method' => 'get',
                        'parameters' => [],
                    ],
                ],
                [
                    'uri' => '/abc',
                    'method' => HttpMethod::POST,
                    'expected' => [
                        'class' => SingleMethodWithMultipleMethodsController::class,
                        'method' => 'post',
                        'parameters' => [],
                    ],
                ],
                [
                    'uri' => '/abc',
                    'method' => HttpMethod::DELETE,
                    'expected' => [
                        'class' => SingleMethodWithMultipleMethodsController::class,
                        'method' => 'delete',
                        'parameters' => [],
                    ],
                ],
            ],
        ];
        // /////////////////////////////////////////////////////////////////////////////////
        // #[Get('/')]
        // #[Get('/abc')]
        // #[Get('/abc/def')]
        // #[Get('/123/456/789')]
        yield 'Same route with multiple methods' => [
            'controllers' => [SegmentRouteMethodWithMultipleRoutesController::class],
            'routes' => [
                'seg' => [
                    '' => [
                        'get' => 0,
                    ],
                    'abc' => [
                        'get' => 0,
                        'seg' => [
                            'def' => [
                                'get' => 0,
                            ],
                        ],
                    ],
                    '123' => [
                        'seg' => [
                            '456' => [
                                'seg' => [
                                    '789' => [
                                        'get' => 0,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'actions' => [
                ['class' => SegmentRouteMethodWithMultipleRoutesController::class, 'method' => 'get'],
            ],
            'routesToResolve' => [
                [
                    'uri' => '/',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => SegmentRouteMethodWithMultipleRoutesController::class,
                        'method' => 'get',
                        'parameters' => [],
                    ],
                ],
                [
                    'uri' => '/abc',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => SegmentRouteMethodWithMultipleRoutesController::class,
                        'method' => 'get',
                        'parameters' => [],
                    ],
                ],
                [
                    'uri' => '/abc/def',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => SegmentRouteMethodWithMultipleRoutesController::class,
                        'method' => 'get',
                        'parameters' => [],
                    ],
                ],
                [
                    'uri' => '/123/456/789',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => SegmentRouteMethodWithMultipleRoutesController::class,
                        'method' => 'get',
                        'parameters' => [],
                    ],
                ],
            ],
        ];
        // /////////////////////////////////////////////////////////////////////////////////
        // #[Get('/:para1')]
        // #[Get('/abc/:para1')]
        // #[Get('/:para1/def')]
        // #[Get('/ghi/:para1/jkl')]
        yield 'Parameter route with multiple routes' => [
            'controllers' => [ParameterRouteMethodWithMultipleRoutesController::class],
            'routes' => [
                'seg' => [
                    'abc' => [
                        'par' => [
                            'name' => 'para1',
                            'get' => 0,
                        ],
                    ],
                    'ghi' => [
                        'par' => [
                            'name' => 'para1',
                            'seg' => [
                                'jkl' => [
                                    'get' => 0,
                                ],
                            ],
                        ],
                    ],
                ],
                'par' => [
                    'name' => 'para1',
                    'get' => 0,
                    'seg' => [
                        'def' => [
                            'get' => 0,
                        ],
                    ],
                ],
            ],
            'actions' => [
                ['class' => ParameterRouteMethodWithMultipleRoutesController::class, 'method' => 'get'],
            ],
            'routesToResolve' => [
                [
                    'uri' => '/',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => ParameterRouteMethodWithMultipleRoutesController::class,
                        'method' => 'get',
                        'parameters' => ['para1' => ''],
                    ],
                ],
                [
                    'uri' => '/123',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => ParameterRouteMethodWithMultipleRoutesController::class,
                        'method' => 'get',
                        'parameters' => ['para1' => '123'],
                    ],
                ],
                [
                    'uri' => '/abc',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => ParameterRouteMethodWithMultipleRoutesController::class,
                        'method' => 'get',
                        'parameters' => ['para1' => ''],
                    ],
                ],
                [
                    'uri' => '/abc/123',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => ParameterRouteMethodWithMultipleRoutesController::class,
                        'method' => 'get',
                        'parameters' => ['para1' => '123'],
                    ],
                ],
                [
                    'uri' => '//def',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => ParameterRouteMethodWithMultipleRoutesController::class,
                        'method' => 'get',
                        'parameters' => ['para1' => ''],
                    ],
                ],
                [
                    'uri' => '/123/def',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => ParameterRouteMethodWithMultipleRoutesController::class,
                        'method' => 'get',
                        'parameters' => ['para1' => '123'],
                    ],
                ],
                [
                    'uri' => '/ghi//jkl',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => ParameterRouteMethodWithMultipleRoutesController::class,
                        'method' => 'get',
                        'parameters' => ['para1' => ''],
                    ],
                ],
                [
                    'uri' => '/ghi/123/jkl',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => ParameterRouteMethodWithMultipleRoutesController::class,
                        'method' => 'get',
                        'parameters' => ['para1' => '123'],
                    ],
                ],
            ],
        ];
        // /////////////////////////////////////////////////////////////////////////////////
        // #[Get('/abc/def/ghi/jkl/mno/pqr/stu/vwx/:para1')]
        yield 'Long route controller' => [
            'controllers' => [LongRouteController::class],
            'routes' => [
                'seg' => [
                    'abc' => [
                        'seg' => [
                            'def' => [
                                'seg' => [
                                    'ghi' => [
                                        'seg' => [
                                            'jkl' => [
                                                'seg' => [
                                                    'mno' => [
                                                        'seg' => [
                                                            'pqr' => [
                                                                'seg' => [
                                                                    'stu' => [
                                                                        'seg' => [
                                                                            'vwx' => [
                                                                                'par' => [
                                                                                    'name' => 'para1',
                                                                                    'get' => 0,
                                                                                ],
                                                                            ],
                                                                        ],
                                                                    ],
                                                                ],
                                                            ],
                                                        ],
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'actions' => [
                ['class' => LongRouteController::class, 'method' => 'get'],
            ],
            'routesToResolve' => [
                [
                    'uri' => '/abc/def/ghi/jkl/mno/pqr/stu/vwx/123',
                    'method' => HttpMethod::GET,
                    'expected' => [
                        'class' => LongRouteController::class,
                        'method' => 'get',
                        'parameters' => ['para1' => '123'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  non-empty-string  $route
     */
    #[DataProvider('cases_to_test_registering_invalid_route_throws')]
    public function test_registering_invalid_route_throws(string $route): void
    {
        $class = $this->makeDynamicController($route);
        $this->expectException(RouteNotValidException::class);
        $this->routeRegistry->start([$class]);
    }

    #[DataProvider('cases_to_test_registering_route_with_invalid_segment_name_throws')]
    public function test_registering_route_with_invalid_segment_name_throws(string $segmentName): void
    {
        foreach ([
            "/{$segmentName}",
            "/abc/{$segmentName}",
            "/{$segmentName}/def",
            "/abc/{$segmentName}/def",
        ] as $route) {
            $class = $this->makeDynamicController($route);
            $this->expectException(RouteNotValidException::class);
            $this->routeRegistry->start([$class]);
        }
    }

    /**
     * @param  non-empty-string  $route
     */
    #[DataProvider('cases_to_test_registering_conflicting_routes_throws')]
    public function test_registering_conflicting_routes_throws(string $route): void
    {
        $class1 = $this->makeDynamicController($route);
        $class2 = $this->makeDynamicController($route);

        $this->expectException(RouteConflictException::class);
        $this->routeRegistry->start([$class1, $class2]);
    }

    public function test_resolving_non_existent_route_without_cache_throws(): void
    {
        // Simulate empty cache to force route registration
        $this->cacheMock
            ->expects($this->exactly(2))
            ->method('get')
            ->willReturnMap([
                [$this->CACHE_KEY_ROUTES, null, null],      // $key, $default, return value
                [$this->CACHE_KEY_ACTIONS, null, null],
            ]);

        // Assert that routes and actions will be cached
        $routesKey = $this->CACHE_KEY_ROUTES;
        $actionsKey = $this->CACHE_KEY_ACTIONS;

        $this->cacheMock
            ->expects($this->exactly(2))
            ->method('set')
            ->willReturnCallback(function (string $key, mixed $value) use ($routesKey, $actionsKey): bool {
                $expected = [
                    $routesKey => json_encode(['seg' => []], JSON_THROW_ON_ERROR),
                    $actionsKey => json_encode(value: [], flags: JSON_THROW_ON_ERROR),
                ];

                if (! array_key_exists($key, $expected)) {
                    self::fail("Cache key not expected: {$key}");
                }

                if ($value !== $expected[$key]) {
                    self::fail(
                        "Unexpected value for `{$key}`: ".var_export(value: $value, return: true).' instead of '.var_export(
                            value: $expected[$key],
                            return: true,
                        ),
                    );
                }

                return true;
            });

        $this->routeRegistry->start([]);
        $this->expectException(RouteNotFoundException::class);
        self::fail(
            'It gave ' . get_debug_type($this->routeRegistry->resolve(new Request(
                method: HttpMethod::GET,
                target: '/non-existent',
                query: [],
                parsedBody: [],
                headers: [],
                serverParams: [],
            ))),
        );
    }

    public function test_resolving_non_existent_route_from_cache_throws(): void
    {
        $this->cacheMock
            ->expects($this->exactly(2))
            ->method('get')
            ->willReturnMap([
                [$this->CACHE_KEY_ROUTES, null, json_encode(value: [], flags: JSON_THROW_ON_ERROR)],
                [$this->CACHE_KEY_ACTIONS, null, json_encode(value: [], flags: JSON_THROW_ON_ERROR)],
            ]);

        $this->routeRegistry->start([]);
        $this->expectException(RouteNotFoundException::class);
        self::fail(
            'It gave ' . get_debug_type($this->routeRegistry->resolve(new Request(
                method: HttpMethod::GET,
                target: '/non-existent',
                query: [],
                parsedBody: [],
                headers: [],
                serverParams: [],
            ))),
        );
    }

    public function test_resolve_existing_route_with_wrong_method_without_cache_throws(): void
    {
        // Simulate empty cache to force route registration
        $this->cacheMock
            ->expects($this->exactly(2))
            ->method('get')
            ->willReturnMap([
                [$this->CACHE_KEY_ROUTES, null, null],      // $key, $default, return value
                [$this->CACHE_KEY_ACTIONS, null, null],
            ]);

        $this->routeRegistry->start([SingleMethodWithMultipleMethodsController::class]);
        $this->expectException(RouteNotFoundException::class);
        self::fail(
            'It gave ' . get_debug_type($this->routeRegistry->resolve(new Request(
                method: HttpMethod::PUT,
                target: '/abc',
                query: [],
                parsedBody: [],
                headers: [],
                serverParams: [],
            ))),
        );
    }

    public function test_resolve_existing_route_with_wrong_method_from_cache_throws(): void
    {
        $routes = [
            'seg' => [
                'abc' => [
                    'get' => 0,
                ],
            ],
        ];

        $actions = [['class' => SingleMethodWithMultipleMethodsController::class, 'method' => 'get']];

        $this->cacheMock->expects($this->atLeast(2))
            ->method('get')
            ->willReturnMap([
                [$this->CACHE_KEY_ROUTES, null, json_encode($routes, JSON_THROW_ON_ERROR)],
                [$this->CACHE_KEY_ACTIONS, null, json_encode($actions, JSON_THROW_ON_ERROR)],
            ]);

        $this->routeRegistry->start([]);
        $this->expectException(RouteNotFoundException::class);
        self::fail(
            'It gave ' . get_debug_type($this->routeRegistry->resolve(new Request(
                method: HttpMethod::POST,
                target: '/abc',
                query: [],
                parsedBody: [],
                headers: [],
                serverParams: [],
            ))),
        );
    }

    /**
     * @param  list<class-string>  $controllers
     * @param  array<mixed>  $routes
     * @param  list<ControllerAction>  $actions
     * @param list<array{
     *      uri: non-empty-string,
     *      method: HttpMethod,
     *      expected: Actionable|Exception
     * }> $routesToResolve
     */
    #[DataProvider('cases_to_test_valid_routes')]
    public function test_valid_routes_are_registered_and_resolved_without_cache(array $controllers, array $routes, array $actions, array $routesToResolve): void
    {
        // Simulate empty cache to force route registration
        $this->cacheMock
            ->expects($this->exactly(2))
            ->method('get')
            ->willReturnMap([
                [$this->CACHE_KEY_ROUTES, null, null],      // $key, $default, return value
                [$this->CACHE_KEY_ACTIONS, null, null],
            ]);

        // Assert that routes and actions will be cached
        $routesKey = $this->CACHE_KEY_ROUTES;
        $actionsKey = $this->CACHE_KEY_ACTIONS;

        $this->cacheMock
            ->expects($this->exactly(2))
            ->method('set')
            ->willReturnCallback(function (string $key, mixed $value) use ($routesKey, $actionsKey, $routes, $actions): bool {
                $expected = [
                    $routesKey => json_encode($routes, JSON_THROW_ON_ERROR),
                    $actionsKey => json_encode($actions, JSON_THROW_ON_ERROR),
                ];

                if (! array_key_exists($key, $expected)) {
                    self::fail("Cache key not expected: {$key}");
                }

                if ($value !== $expected[$key]) {
                    self::fail(
                        "Unexpected value for `{$key}`: ".var_export(value: $value, return: true).' instead of '.var_export(
                            value: $expected[$key],
                            return: true,
                        ),
                    );
                }

                return true;
            });

        $this->routeRegistry->start($controllers);

        // Test routes
        foreach ($routesToResolve as $routeToResolve) {

            if ($routeToResolve['expected'] instanceof Exception) { // todo: remove?
                $this->expectException($routeToResolve['expected']::class);
            }

            $actionable = $this->routeRegistry->resolve(new Request(
                method: $routeToResolve['method'],
                target: $routeToResolve['uri'],
                query: [],
                parsedBody: [],
                headers: [],
                serverParams: [],
            ));

            if (! $routeToResolve['expected'] instanceof Exception) {
                $this->assertSame($routeToResolve['expected'], $actionable);
            }
        }
    }

    /**
     * @param  list<class-string>  $controllers
     * @param  array<mixed>  $routes
     * @param  list<ControllerAction>  $actions
     * @param list<array{
     *      uri: non-empty-string,
     *      method: HttpMethod,
     *      expected: Actionable|Exception
     * }> $routesToResolve
     */
    #[DataProvider('cases_to_test_valid_routes')]
    public function test_valid_routes_are_resolved_from_cache(array $controllers, array $routes, array $actions, array $routesToResolve): void
    {
        // Simulate cache retrieval
        $this->cacheMock
            ->expects($this->exactly(2))
            ->method('get')
            ->willReturnMap([
                [$this->CACHE_KEY_ROUTES, null, json_encode($routes, JSON_THROW_ON_ERROR)],      // $key, $default, return value
                [$this->CACHE_KEY_ACTIONS, null, json_encode($actions, JSON_THROW_ON_ERROR)],
            ]);

        // Pass empty $controllers array to ensure successful cache retrieval overrules passed $controllers array
        $this->routeRegistry->start([]);

        // Test routes
        foreach ($routesToResolve as $routeToResolve) {

            if ($routeToResolve['expected'] instanceof Exception) { // todo: remove?
                $this->expectException($routeToResolve['expected']::class);
            }

            $actionable = $this->routeRegistry->resolve(new Request(
                method: $routeToResolve['method'],
                target: $routeToResolve['uri'],
                query: [],
                parsedBody: [],
                headers: [],
                serverParams: [],
            ));

            if (! $routeToResolve['expected'] instanceof Exception) {
                $this->assertSame($routeToResolve['expected'], $actionable);
            }
        }
    }

    /**
     * @param  non-empty-string  $route
     * @return class-string
     */
    private function makeDynamicController(string $route): string
    {
        $className = 'TestController_'.bin2hex(random_bytes(8));

        $classCode = <<<PHP
            namespace DynamicTest;
            use App\Framework\Routing\Attributes\Get;
            class {$className} {
                #[Get('$route')]
                public function get(): void {}
            }
        PHP;

        eval($classCode); // @phpstan-ignore disallowed.eval (attribute arguments must be constant, so data-provider routes need generated classes)

        /** @var class-string */
        $output = "DynamicTest\\{$className}";

        return $output;
    }
}
