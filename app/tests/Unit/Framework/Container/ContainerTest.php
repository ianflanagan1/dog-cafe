<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Container;

use App\Framework\Container\Container;
use App\Framework\Container\ContainerException;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use SplFixedArray;
use stdClass;
use Tests\Fixtures\Container\AbstractClass;
use Tests\Fixtures\Container\AutowiringA;
use Tests\Fixtures\Container\AutowiringB;
use Tests\Fixtures\Container\AutowiringC1;
use Tests\Fixtures\Container\AutowiringC2;
use Tests\Fixtures\Container\AutowiringD;
use Tests\Fixtures\Container\CircularA;
use Tests\Fixtures\Container\ClassWithContainer;
use Tests\Fixtures\Container\NoConstructor;
use Tests\Fixtures\Container\NoDefaults;
use Tests\Fixtures\Container\NoParameters;
use Tests\Fixtures\Container\TestClass;

final class ContainerTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{instructions: array<non-empty-string, (object | string)>, idToTest: non-empty-string, expectedClass: class-string}>
     */
    public static function cases_to_test_set_and_get(): Iterator
    {
        yield 'object' => [
            'instructions' => [
                'id' => new stdClass(),
            ],
            'idToTest' => 'id',
            'expectedClass' => stdClass::class,
        ];
        yield 'string' => [
            'instructions' => [
                'id' => stdClass::class,
            ],
            'idToTest' => 'id',
            'expectedClass' => stdClass::class,
        ];
        yield 'closure' => [
            'instructions' => [
                'id' => fn (): stdClass => new stdClass(),
            ],
            'idToTest' => 'id',
            'expectedClass' => stdClass::class,
        ];
        yield 'closure_arrow_function' => [
            'instructions' => [
                'id' => static fn (): stdClass => new stdClass(),
            ],
            'idToTest' => 'id',
            'expectedClass' => stdClass::class,
        ];
        yield 'closure_of_a_static_method' => [
            'instructions' => [
                'id' => TestClass::createInstance(...),
            ],
            'idToTest' => 'id',
            'expectedClass' => stdClass::class,
        ];
    }

    public function test_container_injects_itself(): void
    {
        $container = new Container([
            'id' => function (ContainerInterface $containerFromInterface, Container $containerFromClass): ClassWithContainer {
                $this->assertInstanceOf(Container::class, $containerFromInterface);

                return new ClassWithContainer($containerFromInterface, $containerFromClass);
            },
        ]);

        $a = $container->get('id');

        $this->assertTrue(isset($a->containerFromInterface));
        $this->assertTrue(isset($a->containerFromClass));

        $this->assertSame($container, $a->containerFromInterface);
        $this->assertSame($container, $a->containerFromClass);
    }

    public function test_get_caches_result_for_closure(): void
    {
        $container = new Container([
            'id' => static fn (): stdClass => new stdClass(),
        ]);

        $a = $container->get('id');
        $b = $container->get('id');

        $this->assertSame($a, $b);
    }

    public function test_get_caches_result_for_class(): void
    {
        $container = new Container([]);

        $a = $container->get(stdClass::class);
        $b = $container->get(stdClass::class);

        $this->assertSame($a, $b);
    }

    public function test_get_throws_exception_for_closure_parameter_without_type_hint(): void
    {
        $container = new Container([
            'id' => fn ($noType): stdClass => new stdClass(), // @phpstan-ignore shipmonk.unknownClosureParamType, shipmonk.unusedParameter (the missing type is what's under test)
        ]);

        $this->expectException(ContainerException::class);
        self::fail('It gave ' . get_debug_type($container->get('id')));
    }

    public function test_get_resolves_class_with_no_constructor(): void
    {
        $container = new Container([]);
        $a = $container->get(NoConstructor::class);
        $this->assertInstanceOf(NoConstructor::class, $a);
    }

    public function test_get_resolves_class_with_no_parameters(): void
    {
        $container = new Container([]);
        $a = $container->get(NoParameters::class);
        $this->assertInstanceOf(NoParameters::class, $a);
    }

    public function test_get_resolves_class_with_parameters(): void
    {
        $container = new Container([]);
        $a = $container->get(NoParameters::class);
        $this->assertInstanceOf(NoParameters::class, $a);
    }

    public function test_get_gives_a_parameter_its_default(): void
    {
        $container = new Container([]);
        $a = $container->get(SplFixedArray::class);

        $this->assertInstanceOf(SplFixedArray::class, $a);
        $this->assertSame(0, $a->getSize());
    }

    public function test_get_follows_an_instruction_rather_than_a_parameters_default(): void
    {
        $container = new Container([
            SplFixedArray::class => fn (): SplFixedArray => new SplFixedArray(3),
        ]);
        $a = $container->get(SplFixedArray::class);

        $this->assertInstanceOf(SplFixedArray::class, $a);
        $this->assertSame(3, $a->getSize());
    }

    public function test_get_resolves_nested_autowiring(): void
    {
        $container = new Container([]);
        $a = $container->get(AutowiringA::class);

        $this->assertInstanceOf(AutowiringA::class, $a);
        $this->assertSame($container->get(AutowiringB::class), $a->b);
        $this->assertSame($container->get(AutowiringC1::class), $a->b->c1);
        $this->assertSame($container->get(AutowiringC2::class), $a->b->c2);
        $this->assertSame($container->get(AutowiringD::class), $a->d);
        $this->assertSame($a->d, $a->b->d);
        $this->assertSame($a->d, $a->b->c1->d);
    }

    public function test_get_resolves_nested_autowiring_with_separate_instances(): void
    {
        $dOfA = new AutowiringD();
        $dOfB = new AutowiringD();
        $dOfC1 = new AutowiringD();
        $container = new Container([
            AutowiringA::class => function (ContainerInterface $container) use ($dOfA): AutowiringA {

                /** @var AutowiringB */
                $b = $container->get(AutowiringB::class);

                return new AutowiringA($b, $dOfA);
            },
            AutowiringB::class => function (ContainerInterface $container, AutowiringC2 $autowiringC2) use ($dOfB): AutowiringB {

                /** @var AutowiringC1 */
                $c1 = $container->get(AutowiringC1::class);

                return new AutowiringB(
                    c1: $c1,
                    c2: $autowiringC2,
                    d: $dOfB,
                );
            },
            AutowiringC1::class => fn (): AutowiringC1 => new AutowiringC1($dOfC1),
        ]);

        $a = $container->get(AutowiringA::class);

        $this->assertInstanceOf(AutowiringA::class, $a);
        $this->assertSame($container->get(AutowiringC2::class), $a->b->c2);
        $this->assertSame($dOfA, $a->d);
        $this->assertSame($dOfB, $a->b->d);
        $this->assertSame($dOfC1, $a->b->c1->d);
    }

    public function test_get_resolves_closure_with_dependencies(): void
    {
        $container = new Container([
            stdClass::class => function (AutowiringD $autowiringD): stdClass {
                $obj = new stdClass();
                $obj->d = $autowiringD;

                return $obj;
            },
        ]);

        $object = $container->get(stdClass::class);
        $this->assertInstanceOf(stdClass::class, $object);
        $this->assertSame($container->get(AutowiringD::class), $object->d);
    }

    public function test_get_throws_exception_for_autowiring_without_defaults(): void
    {
        $container = new Container([]);

        $this->expectException(ContainerException::class);
        self::fail('It gave ' . get_debug_type($container->get(NoDefaults::class)));
    }

    public function test_get_throws_exception_for_autowiring_with_circular_reference(): void
    {
        $container = new Container([]);

        $this->expectException(ContainerException::class);
        self::fail('It gave ' . get_debug_type($container->get(CircularA::class)));
    }

    public function test_get_throws_exception_for_nonexistent_class(): void
    {
        $container = new Container([]);
        $this->expectException(NotFoundExceptionInterface::class);
        self::fail('It gave ' . get_debug_type($container->get('nonexistent')));
    }

    public function test_get_throws_exception_for_non_instantiable_class(): void
    {
        $container = new Container([]);

        $this->expectException(ContainerException::class);
        self::fail('It gave ' . get_debug_type($container->get(AbstractClass::class)));
    }

    public function test_has(): void
    {
        $container = new Container([
            'id' => new stdClass(),
        ]);
        $this->assertTrue($container->has('id'));
        $this->assertFalse($container->has('nonexistent'));
    }

    /**
     * @param array<
     *      non-empty-string,
     *      string|object,
     * > $instructions
     * @param  non-empty-string  $idToTest
     * @param  class-string  $expectedClass
     */
    #[DataProvider('cases_to_test_set_and_get')]
    public function test_set_and_get(array $instructions, string $idToTest, string $expectedClass): void
    {
        $container = new Container([]);

        foreach ($instructions as $id => $instruction) {
            $container->set($id, $instruction);
        }

        $a = $container->get($idToTest);
        $b = $container->get($idToTest);
        $this->assertInstanceOf($expectedClass, $a);
        $this->assertSame($a, $b);
    }

    public function test_set_overwrites_existing_entry(): void
    {
        $container = new Container([
            'id' => new stdClass(),
        ]);

        $a = $container->get('id');

        $this->assertInstanceOf(stdClass::class, $a);

        $b = new stdClass();
        $container->set('id', $b);

        $this->assertNotSame($a, $container->get('id'));
    }
}
