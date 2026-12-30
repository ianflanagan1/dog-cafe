<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Console;

use App\Framework\Console\StandardStreams;
use IanFlanagan\PhpConsole\Console;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\RecordedStreams;

final class StandardStreamsTest extends TestCase
{
    public function test_a_line_goes_to_standard_output_and_an_error_to_standard_error_each_on_a_line_of_its_own(): void
    {
        $standardStreams = new StandardStreams(new Console());

        RecordedStreams::register();

        try {
            $standardStreams->line('a line');
            $standardStreams->line('another');
            $standardStreams->error('an error');
        } finally {
            RecordedStreams::unregister();
        }

        $this->assertSame(
            ['php://stdout' => "a line\nanother\n", 'php://stderr' => "an error\n"],
            RecordedStreams::$written,
        );
    }
}
