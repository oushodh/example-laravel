@props(['title'])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="{{ asset('app.css') }}">
    <script src="{{ asset('search.js') }}" defer></script>
</head>
<body>
    <a class="skip" href="#main">Skip to the page</a>
    <header class="top">
        <div class="wrap">
            <a class="name" href="{{ route('products.index') }}">{{ config('app.name') }}</a>
            <nav aria-label="Main">
                <a href="{{ route('products.index') }}" @if (request()->routeIs('products.index')) aria-current="page" @endif>Products</a>
                <a href="{{ route('products.create') }}" @if (request()->routeIs('products.create')) aria-current="page" @endif>Add a product</a>
            </nav>
        </div>
    </header>
    <main id="main" class="wrap">
        @unless (App\Services\Oushodh::hasKey())
            <p class="notice">Set <code>OUSHODH_API_KEY</code> in <code>.env</code>, then start again. Get a free key: <a href="https://app.oushodh.dev/keys">https://app.oushodh.dev/keys</a></p>
        @endunless
        {{ $slot }}
    </main>
    <footer class="wrap">Medicine details come from <a href="https://oushodh.dev">Oushodh</a>. Not medical advice: the data describes medicines.</footer>
</body>
</html>
