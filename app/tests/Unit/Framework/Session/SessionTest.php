<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Session;

use App\Framework\Session\CookieSenderInterface;
use App\Framework\Session\Session;
use App\Framework\Session\SessionException;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\RecordingCookieSender;

#[RunTestsInSeparateProcesses]
final class SessionTest extends TestCase
{
    private const array REDIS_CONFIG = ['host' => 'redis', 'port' => 6379, 'password' => 'secret'];

    public function test_the_session_starts_with_the_app_config(): void
    {
        $options = Session::redisStartOptions(
            redisConfig: self::REDIS_CONFIG,
            options: ['name' => 'APPSESSID', 'cookie_samesite' => 'Strict'],
        );

        $this->assertSame('APPSESSID', $options['name'] ?? null);
        $this->assertSame('Strict', $options['cookie_samesite'] ?? null);
    }

    public function test_sessions_are_stored_in_the_configured_redis_whatever_the_app_config_says(): void
    {
        $options = Session::redisStartOptions(
            redisConfig: self::REDIS_CONFIG,
            options: ['save_handler' => 'files', 'save_path' => '/tmp'],
        );

        $this->assertSame('redis', $options['save_handler'] ?? null);
        $this->assertSame('tcp://redis:6379?auth=secret&timeout=2.5', $options['save_path'] ?? null);
    }

    public function test_a_redis_session_is_refused_without_locking_because_concurrent_requests_would_overwrite_each_other(): void
    {
        ini_set('redis.session.locking_enabled', '0');
        $session = new Session(
            startOptions: Session::redisStartOptions(redisConfig: self::REDIS_CONFIG, options: []),
            cookieSender: new RecordingCookieSender(),
        );

        $this->expectException(SessionException::class);
        $this->expectExceptionMessage('redis.session.locking_enabled');

        self::fail('It gave ' . get_debug_type($session->get('key')));
    }

    public function test_constructing_the_session_does_not_start_it(): void
    {
        $session = $this->fileSession(new RecordingCookieSender());

        $this->assertSame(PHP_SESSION_NONE, session_status());

        $session->close();
    }

    public function test_the_session_starts_on_first_use(): void
    {
        $session = $this->fileSession(new RecordingCookieSender());

        $this->assertNull($session->get('key'));

        $this->assertSame(PHP_SESSION_ACTIVE, session_status());
    }

    public function test_closing_ends_the_session_and_can_be_repeated(): void
    {
        $session = $this->fileSession(new RecordingCookieSender());
        $session->put('key', 'value');

        $session->close();
        $session->close();

        $this->assertSame(PHP_SESSION_NONE, session_status());
    }

    public function test_closing_an_unused_session_does_not_start_it(): void
    {
        $session = $this->fileSession(new RecordingCookieSender());

        $session->close();

        $this->assertSame(PHP_SESSION_NONE, session_status());
    }

    public function test_values_can_still_be_read_after_closing(): void
    {
        $session = $this->fileSession(new RecordingCookieSender());
        $session->put('key', 'value');

        $session->close();

        $this->assertSame('value', $session->get('key'));
    }

    public function test_reading_a_session_closed_before_use_does_not_hold_it_open(): void
    {
        $session = $this->fileSession(new RecordingCookieSender());
        $session->close();

        $this->assertNull($session->get('key'));

        $this->assertSame(PHP_SESSION_NONE, session_status());
    }

    public function test_writing_after_closing_is_refused_because_it_would_not_be_saved(): void
    {
        $session = $this->fileSession(new RecordingCookieSender());
        $session->close();

        $this->expectException(SessionException::class);

        $session->put('key', 'value');
    }

    public function test_regenerating_gives_the_session_a_new_id_and_keeps_its_data(): void
    {
        $session = $this->fileSession(new RecordingCookieSender());
        $session->put('key', 'value');

        $oldId = session_id();

        $session->regenerate();

        $this->assertNotSame($oldId, session_id());
        $this->assertSame('value', $session->get('key'));
    }

    public function test_destroying_the_session_discards_its_data(): void
    {
        $session = $this->fileSession(new RecordingCookieSender());
        $session->put('key', 'value');

        $session->destroy();

        $this->assertNull($session->get('key'));
        $this->assertSame(PHP_SESSION_NONE, session_status());
    }

    public function test_destroying_the_session_expires_its_cookie_in_the_browser(): void
    {
        $recordingCookieSender = new RecordingCookieSender();
        $session = $this->fileSession($recordingCookieSender);
        $session->put('key', 'value');

        $session->destroy();

        $this->assertCount(1, $recordingCookieSender->sentCookies);
        $cookie = $recordingCookieSender->sentCookies[0];

        $this->assertSame(session_name(), $cookie['name']);
        $this->assertSame('', $cookie['value']);
        $this->assertLessThan(time(), $cookie['options']['expires'] ?? null);
        $this->assertSame('/app', $cookie['options']['path'] ?? null);
        $this->assertSame('example.com', $cookie['options']['domain'] ?? null);
        $this->assertTrue($cookie['options']['httponly'] ?? null);
        $this->assertSame('Strict', $cookie['options']['samesite'] ?? null);
    }

    public function test_writing_after_destroying_is_refused_because_it_would_not_be_saved(): void
    {
        $session = $this->fileSession(new RecordingCookieSender());
        $session->put('key', 'value');
        $session->destroy();

        $this->expectException(SessionException::class);

        $session->put('key', 'value');
    }

    /**
     * A session stored in files, so the start/close behaviour can be exercised without Redis
     */
    private function fileSession(CookieSenderInterface $cookieSender): Session
    {
        return new Session(
            startOptions: [
                'cookie_httponly'   => true,
                'cookie_samesite'   => 'Strict',
                'cookie_path'       => '/app',
                'cookie_domain'     => 'example.com',
                'save_handler'      => 'files',
                'save_path'         => sys_get_temp_dir(),
                'use_cookies'       => false,
            ],
            cookieSender: $cookieSender,
        );
    }
}
