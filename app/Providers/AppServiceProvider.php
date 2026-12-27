<?php

namespace App\Providers;

use App\Services\PageClient;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Oushodh\Client;
use Psr\Http\Message\ResponseInterface;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind('oushodh.http', fn () => HandlerStack::create());

        $this->app->singleton(Client::class, function ($app) {
            $stack = $app->make('oushodh.http');
            $stack->push(Middleware::mapResponse($this->logError(...)));

            return new PageClient(
                apiKey: config('services.oushodh.key'),
                baseUrl: config('services.oushodh.url'),
                timeout: 8.0,
                maxRetries: 2,
                http: new GuzzleClient(['handler' => $stack, 'connect_timeout' => 3]),
            );
        });
    }

    /** The SDK's errors do not carry X-Request-Id, which support asks for. */
    private function logError(ResponseInterface $response): ResponseInterface
    {
        if ($response->getStatusCode() >= 400) {
            Log::warning('Oushodh: error answer', [
                'status' => $response->getStatusCode(),
                'code' => json_decode((string) $response->getBody(), true)['error']['code'] ?? null,
                'request_id' => $response->getHeaderLine('X-Request-Id'),
            ]);
        }

        return $response;
    }
}
