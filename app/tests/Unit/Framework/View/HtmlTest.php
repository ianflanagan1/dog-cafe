<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\View;

use App\Framework\Support\Url;
use App\Framework\View\Html;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class HtmlTest extends TestCase
{
    public function test_a_text_value_is_escaped(): void
    {
        $html = Html::fill('<b title="{title}">{name}</b>', ['title' => '"\'', 'name' => '<i>&']);

        $this->assertSame('<b title="&quot;&#039;">&lt;i&gt;&amp;</b>', $html->markup);
    }

    public function test_numbers_are_written_as_php_writes_them(): void
    {
        $this->assertSame('3 -2 51.5', Html::fill('{int} {whole} {float}', ['int' => 3, 'whole' => -2.0, 'float' => 51.5])->markup);
    }

    public function test_null_leaves_nothing(): void
    {
        $this->assertSame('<p></p>', Html::fill('<p>{text}</p>', ['text' => null])->markup);
    }

    public function test_html_is_not_escaped_again(): void
    {
        $html = Html::fill('<b>{name}</b>', ['name' => '&']);

        $this->assertSame('<p><b>&amp;</b></p>', Html::fill('<p>{bold}</p>', ['bold' => $html])->markup);
    }

    public function test_an_address_is_escaped(): void
    {
        $this->assertSame('<a href="/list?a=1&amp;b=2">', Html::fill('<a href="{url}">', ['url' => Url::from('/list?a=1&b=2')])->markup);
    }

    public function test_a_placeholder_used_twice_is_filled_twice(): void
    {
        $this->assertSame('a a', Html::fill('{x} {x}', ['x' => 'a'])->markup);
    }

    public function test_a_placeholder_inside_a_value_is_left_as_text(): void
    {
        $this->assertSame('{second} b', Html::fill('{first} {second}', ['first' => '{second}', 'second' => 'b'])->markup);
    }

    public function test_a_placeholder_without_a_value_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Html::fill('<b>{name}</b>', []);
    }

    public function test_a_value_without_a_placeholder_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Html::fill('<b></b>', ['name' => 'x']);
    }

    public function test_parts_are_joined_in_order(): void
    {
        $this->assertSame('<i></i><b></b>', Html::concat([Html::fill('<i></i>', []), Html::fill('<b></b>', [])])->markup);
    }
}
