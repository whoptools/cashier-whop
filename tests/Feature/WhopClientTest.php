<?php

namespace WhopTools\Cashier\Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use WhopTools\Cashier\Exceptions\WhopApiException;
use WhopTools\Cashier\Tests\TestCase;
use WhopTools\Cashier\WhopClient;

class WhopClientTest extends TestCase
{
    #[Test]
    public function it_calls_the_production_api_with_the_key(): void
    {
        Http::fake(['api.whop.com/*' => Http::response(['id' => 'biz_1'])]);

        $this->assertSame(['id' => 'biz_1'], app(WhopClient::class)->get('companies/biz_1', ['expand' => 'owner']));

        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->url() === 'https://api.whop.com/api/v1/companies/biz_1?expand=owner'
            && $request->hasHeader('Authorization', 'Bearer apik_test'));
    }

    #[Test]
    public function it_uses_the_sandbox_when_configured(): void
    {
        config(['cashier-whop.sandbox' => true]);
        app()->forgetInstance(WhopClient::class);
        Http::fake(['sandbox-api.whop.com/*' => Http::response(['id' => 'prod_1'])]);

        app(WhopClient::class)->post('products', ['title' => 'Pro']);

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === 'https://sandbox-api.whop.com/api/v1/products'
            && $request->data() === ['title' => 'Pro']);
    }

    #[Test]
    public function an_explicit_url_overrides_both_hosts(): void
    {
        $this->assertSame('http://localhost:4010/api/v1', WhopClient::resolveBaseUrl(true, 'http://localhost:4010/api/v1/'));
        $this->assertSame(WhopClient::SANDBOX_URL, WhopClient::resolveBaseUrl(true));
        $this->assertSame(WhopClient::PRODUCTION_URL, WhopClient::resolveBaseUrl(false));
    }

    #[Test]
    public function it_sends_no_version_pin_by_default(): void
    {
        Http::fake();

        app(WhopClient::class)->get('payments');

        Http::assertSent(fn (Request $request) => ! $request->hasHeader('Api-Version-Date'));
    }

    #[Test]
    public function it_pins_the_api_version_when_configured(): void
    {
        config(['cashier-whop.api_version_date' => '2026-11-17']);
        app()->forgetInstance(WhopClient::class);
        Http::fake();

        app(WhopClient::class)->get('payments');

        Http::assertSent(fn (Request $request) => $request->hasHeader('Api-Version-Date', '2026-11-17'));
    }

    #[Test]
    public function it_turns_error_responses_into_exceptions(): void
    {
        $body = ['error' => ['type' => 'bad_request', 'message' => 'account_id is required', 'code' => 'missing_account']];
        Http::fake(['*' => Http::response($body, 400)]);

        try {
            app(WhopClient::class)->get('payments');
            $this->fail('Expected a WhopApiException.');
        } catch (WhopApiException $exception) {
            $this->assertSame(400, $exception->status);
            $this->assertSame('Whop API request failed with HTTP 400: account_id is required', $exception->getMessage());
            $this->assertSame('bad_request', $exception->errorType());
            $this->assertSame('missing_account', $exception->errorCode());
            $this->assertSame($body, $exception->body);
        }
    }

    #[Test]
    public function it_handles_error_responses_without_a_json_body(): void
    {
        Http::fake(['*' => Http::response('Bad gateway', 502)]);

        try {
            app(WhopClient::class)->get('payments');
            $this->fail('Expected a WhopApiException.');
        } catch (WhopApiException $exception) {
            $this->assertSame('Whop API request failed with HTTP 502', $exception->getMessage());
            $this->assertNull($exception->errorType());
            $this->assertNull($exception->body);
        }
    }

    #[Test]
    public function it_requires_an_api_key(): void
    {
        config(['cashier-whop.api_key' => null]);
        app()->forgetInstance(WhopClient::class);
        Http::fake();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('WHOP_API_KEY');

        app(WhopClient::class)->get('companies');
    }
}
