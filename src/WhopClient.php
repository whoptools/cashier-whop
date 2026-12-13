<?php

namespace WhopTools\Cashier;

use Illuminate\Http\Client\Factory as HttpFactory;
use RuntimeException;
use WhopTools\Cashier\Exceptions\WhopApiException;

/**
 * A minimal client for Whop's REST API (v1).
 *
 * Whop publishes no PHP SDK, so this is a thin layer over Laravel's HTTP
 * client: it adds the API key, picks the production or sandbox host, and
 * turns error responses into WhopApiException. Faking it in tests works the
 * usual way, with Http::fake().
 */
class WhopClient
{
    public const PRODUCTION_URL = 'https://api.whop.com/api/v1';

    public const SANDBOX_URL = 'https://sandbox-api.whop.com/api/v1';

    public function __construct(
        private readonly HttpFactory $http,
        private readonly ?string $apiKey,
        private readonly string $baseUrl = self::PRODUCTION_URL,
        private readonly int $timeout = 30,
        private readonly ?string $apiVersionDate = null,
    ) {}

    public static function resolveBaseUrl(bool $sandbox, ?string $override = null): string
    {
        if (filled($override)) {
            return rtrim($override, '/');
        }

        return $sandbox ? self::SANDBOX_URL : self::PRODUCTION_URL;
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        return $this->send('GET', $path, $query === [] ? [] : ['query' => $query]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function post(string $path, array $data = []): array
    {
        return $this->send('POST', $path, ['json' => $data]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function patch(string $path, array $data = []): array
    {
        return $this->send('PATCH', $path, ['json' => $data]);
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $path): array
    {
        return $this->send('DELETE', $path);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     *
     * @throws WhopApiException
     */
    protected function send(string $method, string $path, array $options = []): array
    {
        if (blank($this->apiKey)) {
            throw new RuntimeException('Set WHOP_API_KEY before calling the Whop API.');
        }

        $request = $this->http
            ->baseUrl($this->baseUrl)
            ->withToken($this->apiKey)
            ->acceptJson()
            ->timeout($this->timeout);

        if (filled($this->apiVersionDate)) {
            $request->withHeaders(['Api-Version-Date' => $this->apiVersionDate]);
        }

        $response = $request->send($method, ltrim($path, '/'), $options);

        if ($response->failed()) {
            throw WhopApiException::fromResponse($response);
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }
}
