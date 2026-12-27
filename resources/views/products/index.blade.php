<x-layout title="Products">
    <div class="head">
        <h1>Products</h1>
        <a class="button" href="{{ route('products.create') }}">Add a product</a>
    </div>

    @if ($products->isEmpty())
        <p>No products yet. Add the first one.</p>
    @else
        <table class="card">
            <thead>
                <tr><th>Product</th><th class="num">Price</th><th class="num">Stock</th></tr>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    <tr>
                        <td><a href="{{ route('products.show', $product->sku) }}">{{ $product->label }}</a><small>SKU {{ $product->sku }}</small></td>
                        <td class="num">Tk {{ $product->price }}</td>
                        <td class="num">{{ $product->stock ?: 'Out of stock' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($products->hasPages())
            <nav class="pages" aria-label="Pages">
                @if ($products->previousPageUrl())<a class="button quiet" href="{{ $products->previousPageUrl() }}">Previous</a>@endif
                <span>Page {{ $products->currentPage() }} of {{ $products->lastPage() }}</span>
                @if ($products->nextPageUrl())<a class="button quiet" href="{{ $products->nextPageUrl() }}">Next</a>@endif
            </nav>
        @endif
    @endif
</x-layout>
