# AGENTS.md

A Laravel 13 pharmacy catalogue on the Oushodh API, through the SDK `oushodh/oushodh-php` (https://oushodh.dev/docs/sdks).

## Rules

- The key is read in `config/services.php` only. Never call `env()` elsewhere, send the key to a browser, or log it.
- Only `app/Services/Oushodh.php` calls the SDK. Controllers call that class.
- Never call the SDK's `medicines()` or `manufacturers()`: they read the whole list, which the terms do not allow.
- Save the medicine's `uuid` and your own fields. Never save or cache a name, price or text from an answer. When an
  answer has another `uuid` than the one asked for, save the returned one.
- Leave out a `null`. Never show 0 or "N/A" for it. Never show or compute a dose.
- An API price is an MRP: show its source beside it.
- A page must open when the API is down or the key is missing.
- Pictures go through `/images/{file}`, with the name check in `Medicine::isPictureName()`.
- Escape with `{{ }}` in Blade and `textContent` in JavaScript.
- Do not invent a field: https://oushodh.dev/docs/medicine lists them.

## Commands

- `composer setup`: packages, `.env`, database, seed rows
- `php artisan serve`: start on http://localhost:8000
- `php artisan test`: tests, no network
- `composer lint`: style check; `vendor/bin/pint` fixes it
