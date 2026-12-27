# Oushodh example: a pharmacy catalogue (Laravel)

A small Laravel 13 app for an online pharmacy: your products, prices and stock, with the medicine's details read live
from the [Oushodh API](https://oushodh.dev/docs) through its PHP SDK.

## Start in 3 steps

You need PHP 8.3 or newer with `pdo_sqlite`, and Composer. There is no Node build.

1. Clone it and set it up. This installs the packages, makes `.env` and creates a SQLite database with four products.

   ```sh
   git clone https://github.com/oushodh/example-laravel.git
   cd example-laravel
   composer setup
   ```

2. Get a free key at https://app.oushodh.dev/keys and put it in `.env`:

   ```
   OUSHODH_API_KEY=your-key
   ```

3. Start it, then open http://localhost:8000.

   ```sh
   php artisan serve
   ```

With no key the app still starts, and its pages say what to do.

## What you get

| Route | What it does |
|---|---|
| `GET /` | Your products, with your price and stock. No API call. |
| `GET /add-product` | The form. A search box picks the medicine. |
| `POST /products` | Saves the medicine's `uuid` with your SKU, name, price and stock. |
| `GET /products/{sku}` | Your fields, and the medicine's details read live. |
| `GET /search?q=` | At least 3 letters. At most 10 rows for the search box, as JSON. |
| `GET /images/{file}` | A medicine picture, passed through this app. |

There is no cart, no checkout and no login.

## How it works

- **The SDK.** The app calls the API with [`oushodh/oushodh-php`](https://oushodh.dev/docs/sdks). `AppServiceProvider`
  builds one `Oushodh\Client`, and `app/Services/Oushodh.php` is the only class that uses it.
- **The key** stays on the server. `config/services.php` reads it from `.env`. The browser talks only to this app, for
  pictures too.
- **IDs, not answers.** The `products` table holds the `uuid` beside your own data. No name, price or text from an
  answer is saved or cached. When two records are merged, the answer carries the `uuid` to keep, and the app saves it.
- **Live details.** The product page reads the medicine each time it opens. A `null` is left out, never shown as 0.
  Prices from the API are MRPs with their source beside them. Your own price is yours.
- **Errors.** A page opens even when the API does not answer: it shows your own fields and "Medicine details are not
  available right now." The SDK tries a `5xx`, a network error and `rate_limited` up to two more times, and never
  repeats `quota_exceeded` or a daily limit. One try takes 8 seconds at most.
- **No long waits.** The SDK waits as long as `Retry-After` says, which can be a minute. A visitor should not wait that
  long, so `app/Services/PageClient.php` turns a wait of more than 5 seconds into an error. Use the plain
  `Oushodh\Client` in a queue job, where waiting is fine.
- The log gets the status, the error code and the `X-Request-Id`, never the key.

## Where to change things

| I want to… | File |
|---|---|
| change the timeout or the retries | `app/Providers/AppServiceProvider.php` |
| call another endpoint | `app/Services/Oushodh.php` |
| show another field of a medicine | `app/Services/Medicine.php` |
| add a column to my products | `database/migrations/`, `app/Models/Product.php`, `ProductController` |
| change a page | `resources/views/` |
| change the look | `public/app.css` |
| change the search box | `public/search.js` |
| change the shop's name | `APP_NAME` in `.env` |

## Tests

```sh
php artisan test     # no key and no network
composer lint        # style, with Pint
```

## Put it online

1. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_KEY` (from `php artisan key:generate --show`) and
   `OUSHODH_API_KEY` on the server.
2. Run `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force` and `php artisan optimize`.
3. Point the web server at `public/`. PHP must be able to write to `storage/`, `bootstrap/cache/` and `database/`.
4. Put a login in front of `/add-product`, `/products` and `/search` first. Without one, anybody can add products and
   use up your requests.

A live site needs a production key, which needs a plan. A free key is for trying things out.

## Limits

- [Limits and quota](https://oushodh.dev/docs/rate-limits): a free account has 300 requests a month, 10 a minute, and 30 searches a minute.
  Each search and each product page is one request.
- [What you may store](https://oushodh.dev/docs/what-you-may-store): IDs and your own records, not a copy of the answers.

## Links

- SDKs: https://oushodh.dev/docs/sdks
- Integration guide: https://oushodh.dev/docs/integration
- Terms of use: https://oushodh.dev/terms-of-use

Not medical advice: the data describes medicines.

Licence: MIT.
