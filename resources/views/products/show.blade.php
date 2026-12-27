<x-layout :title="$product->label">
    <a class="back" href="{{ route('products.index') }}">All products</a>
    <h1>{{ $product->label }}</h1>

    <section class="card pad">
        <h2>Your shop</h2>
        <dl>
            <div><dt>SKU</dt><dd>{{ $product->sku }}</dd></div>
            <div><dt>Price</dt><dd>Tk {{ $product->price }}</dd></div>
            <div><dt>Stock</dt><dd>{{ $product->stock ?: 'Out of stock' }}</dd></div>
        </dl>
    </section>

    <section class="card pad">
        <h2>{{ $medicine?->name ?? 'Medicine details' }}</h2>
        @if ($medicine)
            @if ($picture = $medicine->picture())
                <img class="picture" src="{{ route('medicines.image', $picture) }}" alt="{{ $medicine->name }}" width="220" height="220">
            @endif
            <dl>
                @foreach ($medicine->facts() as $name => $value)
                    <div><dt>{{ $name }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
            @if ($prices = $medicine->prices())
                <h3>MRP</h3>
                <dl>
                    @foreach ($prices as $price)
                        <div><dt>{{ $price['label'] }}</dt><dd>Tk {{ number_format($price['amount'], 2) }} <small>Source: {{ $price['source'] }}</small></dd></div>
                    @endforeach
                </dl>
            @endif
        @else
            <p>Medicine details are not available right now.</p>
        @endif
    </section>
</x-layout>
