<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Commands;

use App\Console\Commands\AboutCommand;
use App\Framework\Console\CommandInterface;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeOutput;
use Tests\Fixtures\ParsedSettings;

final class AboutCommandTest extends TestCase
{
    public function test_it_shows_the_environment_url_and_php_version(): void
    {
        $fakeOutput = new FakeOutput();

        $exitCode = $this->command()->run(args: [], output: $fakeOutput);

        $this->assertSame(CommandInterface::SUCCESS, $exitCode);
        $this->assertStringContainsString(
            'Environment:  testing',
            implode("\n", $fakeOutput->lines),
        );
        $this->assertStringContainsString(
            'URL:          https://example.test',
            implode("\n", $fakeOutput->lines),
        );
        $this->assertStringContainsString(
            'PHP:          ' . PHP_VERSION,
            implode("\n", $fakeOutput->lines),
        );
    }

    public function test_it_rejects_arguments_as_invalid(): void
    {
        $fakeOutput = new FakeOutput();

        $exitCode = $this->command()->run(['extra'], $fakeOutput);

        $this->assertSame(CommandInterface::INVALID, $exitCode);
        $this->assertSame([], $fakeOutput->lines);
        $this->assertSame(['about takes no arguments'], $fakeOutput->errors);
    }

    private function command(): AboutCommand
    {
        return new AboutCommand(ParsedSettings::with(['APP_ENV' => 'testing', 'APP_URL' => 'https://example.test']));
    }
}
