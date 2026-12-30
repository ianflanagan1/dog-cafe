<?php

declare(strict_types=1);

namespace Tests\Unit\JsonApi;

use App\JsonApi\JsonAnswer;
use App\JsonApi\JsonApiError;
use IanFlanagan\PhpHttpClient\HttpResponse;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class JsonAnswerTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{int, string, JsonApiError}>
     */
    public static function responsesWithoutAnAnswer(): Iterator
    {
        yield 'an error status' => [400, '{"error":"invalid_grant"}', JsonApiError::Refused];
        yield 'a choice of addresses' => [300, '{}', JsonApiError::Refused];
        yield 'a redirect' => [302, '{}', JsonApiError::Refused];
        yield 'an empty body' => [200, '', JsonApiError::NotJson];
        yield 'a page' => [200, '<html></html>', JsonApiError::NotJson];
        yield 'JSON that is only text' => [200, '"token"', JsonApiError::NotJson];
    }

    public function test_a_successful_response_gives_its_json(): void
    {
        $result = JsonAnswer::read($this->response(status: 200, body: '{"access_token":"abc"}'));

        $this->assertInstanceOf(Success::class, $result);
        $this->assertSame(['access_token' => 'abc'], $result->value);
    }

    #[DataProvider('responsesWithoutAnAnswer')]
    public function test_any_other_response_gives_no_answer(int $status, string $body, JsonApiError $jsonApiError): void
    {
        $result = JsonAnswer::read($this->response($status, $body));

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame($jsonApiError, $result->error);
    }

    private function response(int $status, string $body): HttpResponse
    {
        $result = HttpResponse::parse("HTTP/1.1 {$status} Any\r\ncontent-type: application/json\r\n\r\n", $body);

        return $result instanceof Success
            ? $result->value
            : self::fail('The response is not valid');
    }
}
