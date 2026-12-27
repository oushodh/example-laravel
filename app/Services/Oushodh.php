<?php

namespace App\Services;

use App\Exceptions\OushodhUnavailable;
use Closure;
use Illuminate\Support\Facades\Log;
use Oushodh\Client;
use Oushodh\Exception\OushodhException;

/** The one place that calls the Oushodh SDK. Its answers are shown and dropped, never saved or cached. */
class Oushodh
{
    public static function hasKey(): bool
    {
        return filled(config('services.oushodh.key'));
    }

    /** @return list<Medicine> */
    public function search(string $q): array
    {
        $result = $this->call(fn (Client $client) => $client->search($q, limit: 10));

        return array_map(fn ($medicine) => new Medicine($medicine), $result->items);
    }

    public function medicine(string $uuid): Medicine
    {
        return new Medicine($this->call(fn (Client $client) => $client->getMedicine($uuid)));
    }

    /** The bytes of a picture. The SDK sends no key for it. */
    public function image(string $file): string
    {
        return $this->call(fn (Client $client) => $client->getImage($file));
    }

    /**
     * @template T
     *
     * @param  Closure(Client): T  $ask
     * @return T
     */
    private function call(Closure $ask): mixed
    {
        if (! self::hasKey()) {
            throw new OushodhUnavailable('Set OUSHODH_API_KEY in .env, then start again. Get a free key: https://app.oushodh.dev/keys');
        }

        try {
            return $ask(app(Client::class));
        } catch (OushodhException $e) {
            // An error with a status is logged with its request ID in AppServiceProvider.
            if ($e->status === null) {
                Log::warning('Oushodh: '.$e->getMessage());
            }

            throw new OushodhUnavailable('Search is not available right now. Try again in a moment.');
        }
    }
}
