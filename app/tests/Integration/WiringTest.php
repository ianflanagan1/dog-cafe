<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Framework\Session\Auth;
use App\Framework\Session\FormTokens;
use App\Framework\Session\VisitorSessions;
use App\Settings\Variable;
use App\Wiring;
use IanFlanagan\PhpClock\Clock;
use IanFlanagan\PhpClock\FakeClock;
use IanFlanagan\PhpClock\Instant;
use IanFlanagan\PhpClock\SystemClock;
use IanFlanagan\PhpHttpMessages\HttpMethod;
use IanFlanagan\PhpHttpServer\Cookie;
use IanFlanagan\PhpHttpServer\CookieTransport;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpHttpServer\WebResponse;
use IanFlanagan\PhpRandomness\SystemRandomness;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\HostOnly;
use IanFlanagan\PhpSessions\RedisSessions;
use IanFlanagan\PhpSessions\SentSessionId;
use IanFlanagan\PhpSessions\SessionCookie;
use IanFlanagan\PhpSessions\SessionLifetimes;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use PHPUnit\Framework\TestCase;
use Redis;
use Tests\Fixtures\Headers;
use Tests\Fixtures\ParsedSettings;
use Tests\Fixtures\RecordedStreams;
use Tests\Fixtures\Requests;

/**
 * The app as public/index.php builds it, on real servers. It asks for no page, since those need the frontend's build,
 * and nothing that makes the app ask another site.
 */
#[Group('integration')]
final class WiringTest extends TestCase
{
    private const int SECONDS_PER_DAY = 86_400;

    private const string KEY_PREFIX = 'dog-cafe:session:';

    /** @var non-empty-string A picture's file in the app's own media, which no other run of the tests uses */
    private string $picture;

    #[Override]
    protected function setUp(): void
    {
        $this->picture = 'test-' . bin2hex(random_bytes(8)) . '.jpg';
    }

    #[Override]
    protected function tearDown(): void
    {
        if (is_file($this->picturePath())) {
            unlink($this->picturePath());
        }
    }

    /**
     * @return Iterator<non-empty-string, array{string, int}>
     */
    public static function environments(): Iterator
    {
        yield 'on a developer\'s machine, from the database' => ['local', 1];
        yield 'elsewhere, from the cache files, of which there are none' => ['production', 0];
    }

    /**
     * @return Iterator<non-empty-string, array{int, int}>
     */
    public static function sessionAges(): Iterator
    {
        yield 'a year from its last use' => [0, 365];
        yield 'never over a year from its start' => [100, 265];
    }

    #[DataProvider('environments')]
    public function test_where_the_points_of_a_zoomed_out_map_come_from(string $environment, int $points): void
    {
        TestDatabase::execute(
            database: TestDatabase::withEmptyTables(),
            sql: "INSERT INTO venue (ext_id, name, human_url, town_id, town, lat, lng, is_cafe, smart_sort)
                VALUES ('0000000000000000000001', 'The Dog', 'The-Dog', 1, 'London', 51.5, -0.1, true, 1)",
        );

        $webResponse = $this->answer(
            texts: ['APP_ENV' => $environment],
            webRequest: Requests::get(target: '/api/v1/search-map?lat1=51&lat2=52&lng1=-1&lng2=1&zoom=8&timestamp=1', headers: []),
        );

        $this->assertSame(200, $webResponse->status);
        $answer = json_decode(
            json: $webResponse->body,
            associative: null,
            flags: JSON_OBJECT_AS_ARRAY,
        );
        $this->assertIsArray($answer);
        $this->assertIsArray($answer['data'] ?? null);
        $this->assertIsArray($answer['data']['points'] ?? null);
        $this->assertCount($points, $answer['data']['points']);
    }

    #[DataProvider('sessionAges')]
    public function test_a_session_is_kept_for(int $daysOld, int $daysLeft): void
    {
        $this->assertSame(
            [],
            TestDatabase::rows(TestDatabase::withEmptyTables(), 'SELECT id FROM app_user'),
        );
        $sessionId = $this->startSession(
            entries: ['login:state' => '0 /map'],
            clock: new FakeClock(Instant::fromMicrosecondsSinceEpoch(
                new SystemClock()->now()->microsecondsSinceEpoch - $daysOld * self::SECONDS_PER_DAY * 1_000_000,
            )),
        );

        // The login that comes back without a code is logged, and Infection stops at anything on standard error
        RecordedStreams::register();

        try {
            $webResponse = $this->answer(
                texts: [],
                webRequest: Requests::get('/redirect-google-login?state=state', ['cookie' => "DOGCAFEID={$sessionId}"]),
            );
        } finally {
            RecordedStreams::unregister();
        }

        $this->assertSame(
            '/login?location=%2Fmap',
            Headers::first($webResponse, 'location'),
        );
        $this->assertStringContainsString('"A login failed"', RecordedStreams::$written['php://stderr'] ?? '');
        $secondsLeft = $this->secondsLeft($sessionId);
        $this->assertLessThanOrEqual($daysLeft * self::SECONDS_PER_DAY, $secondsLeft);
        $this->assertGreaterThan($daysLeft * self::SECONDS_PER_DAY - 60, $secondsLeft);
    }

    public function test_pictures_on_the_local_disk_are_in_the_apps_own_media(): void
    {
        $directory = dirname($this->picturePath());
        $this->assertTrue(is_dir($directory) || mkdir($directory));
        $this->assertSame(
            5,
            file_put_contents($this->picturePath(), 'image'),
        );

        $this->deleteAccountWithPicture(['MEDIA_DRIVER' => 'local']);

        $this->assertFileDoesNotExist($this->picturePath());
    }

    #[WithEnvironmentVariable('AWS_ACCESS_KEY_ID', 'a-key')]
    #[WithEnvironmentVariable('AWS_SECRET_ACCESS_KEY', 'a-secret')]
    public function test_pictures_in_a_bucket_are_in_that_one_at_its_endpoint_and_region(): void
    {
        $this->deleteAccountWithPicture([
            'MEDIA_DRIVER'      => 's3',
            'MEDIA_S3_BUCKET'   => 'dog-cafe-media',
            'MEDIA_S3_REGION'   => 'eu-west-2',
            'MEDIA_S3_ENDPOINT' => TestWebServer::address(),
        ]);

        $requests = TestWebServer::received("/dog-cafe-media/user/{$this->picture}");
        $this->assertCount(1, $requests->items);
        $this->assertStringStartsWith('DELETE ', $requests->first() ?? '');
        $this->assertStringContainsString('/eu-west-2/s3/', $requests->first() ?? '');
    }

    private static function idIn(Cookie $cookie): string
    {
        return preg_match(
            pattern: '/\ADOGCAFEID=([^;]+);/',
            subject: $cookie->text,
            matches: $matches,
        ) === 1
            ? $matches[1]
            : self::fail('The cookie holds no session');
    }

    /**
     * Has a user with the picture delete their account.
     *
     * @param array<value-of<Variable>, string> $texts
     */
    private function deleteAccountWithPicture(array $texts): void
    {
        $postgresDatabase = TestDatabase::withEmptyTables();
        TestDatabase::execute(
            database: $postgresDatabase,
            sql: "INSERT INTO app_user (email, picture, created_at) VALUES ('me@example.com', '{$this->picture}', NOW())",
        );
        $visitorSessions = $this->visitorSessions(new SystemClock());
        $sessionId = self::idIn(new Auth($visitorSessions->of(Requests::get(target: '/', headers: [])))->login(
            id: 1,
            picture: $this->picture,
        ));
        $headers = ['cookie' => "DOGCAFEID={$sessionId}", 'content-type' => 'application/x-www-form-urlencoded'];
        $token = new FormTokens($visitorSessions->of(Requests::get('/', $headers)))->forPage();

        $webResponse = $this->answer(
            texts: $texts,
            webRequest: Requests::of(
                httpMethod: HttpMethod::Delete,
                target: '/account',
                headers: $headers,
                body: "delete_form_token={$token}",
            ),
        );

        $this->assertSame(204, $webResponse->status);
        $this->assertSame(
            [['active' => false]],
            TestDatabase::rows($postgresDatabase, 'SELECT active FROM app_user'),
        );
    }

    /**
     * What the app answers, with the tests' own servers and the settings.
     *
     * @param array<value-of<Variable>, string> $texts
     */
    private function answer(array $texts, WebRequest $webRequest): WebResponse
    {
        $port = (string) getenv('TEST_REDIS_PORT');
        $password = (string) getenv('TEST_REDIS_PASSWORD');

        return new Wiring(ParsedSettings::with([
            'DB_CORE_HOST'           => (string) getenv('TEST_POSTGRES_DIRECTORY'),
            'POSTGRES_DB'            => TestDatabase::name(),
            'POSTGRES_USER'          => 'postgres',
            'REDIS_HOST'             => '127.0.0.1',
            'REDIS_PORT'             => $port,
            'REDIS_PASSWORD'         => $password,
            'SESSION_REDIS_HOST'     => '127.0.0.1',
            'SESSION_REDIS_PORT'     => $port,
            'SESSION_REDIS_PASSWORD' => $password,
            ...$texts,
        ]))->app()->respond(Success::of($webRequest));
    }

    /**
     * Starts a session as the app does, and gives its ID.
     *
     * @param non-empty-array<non-empty-string, string> $entries
     */
    private function startSession(array $entries, Clock $clock): string
    {
        return self::idIn($this->visitorSessions($clock)->of(Requests::get(target: '/', headers: []))->replace(
            $entries,
        ));
    }

    /**
     * The app's own sessions, at a time of the test's choice.
     */
    private function visitorSessions(Clock $clock): VisitorSessions
    {
        $result = SessionLifetimes::parse(365 * self::SECONDS_PER_DAY, 365 * self::SECONDS_PER_DAY);
        $sessionLifetimes = $result instanceof Success ? $result->value : self::fail('Not lifetimes');

        return new VisitorSessions(
            sessions: new RedisSessions(
                redis: TestRedis::database(),
                keyPrefix: self::KEY_PREFIX,
                lifetimes: $sessionLifetimes,
            ),
            sessionCookie: SessionCookie::of(
                name: 'DOGCAFEID',
                domain: HostOnly::HostOnly,
                transport: CookieTransport::HttpsOnly,
                lifetimes: $sessionLifetimes,
            ),
            clock: $clock,
            randomness: new SystemRandomness(),
        );
    }

    /**
     * How long Redis will keep the session.
     */
    private function secondsLeft(string $sessionId): int
    {
        $redis = new Redis();
        $this->assertTrue($redis->connect('127.0.0.1', (int) getenv('TEST_REDIS_PORT')));
        $this->assertTrue($redis->auth((string) getenv('TEST_REDIS_PASSWORD')));
        $secondsLeft = $redis->ttl(self::KEY_PREFIX . SentSessionId::fromText($sessionId)->key->hash);

        return is_int($secondsLeft) ? $secondsLeft : self::fail('Redis gave no time to live');
    }

    private function picturePath(): string
    {
        return __DIR__ . "/../../storage/media/user/{$this->picture}";
    }
}
