<?php

namespace App\Http\Controllers;

use App\Exceptions\OushodhUnavailable;
use App\Models\Product;
use App\Services\Oushodh;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('products.index', ['products' => Product::query()->orderBy('sku')->paginate(20)]);
    }

    public function create(): View
    {
        return view('products.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $product = Product::create($request->validate([
            'oushodh_uuid' => ['required', 'uuid'],
            'sku' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/D', 'unique:products'],
            'label' => ['required', 'string', 'max:150'],
            'price' => ['required', 'decimal:0,2', 'min:0', 'max:9999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:9999999'],
        ], [
            'oushodh_uuid.*' => 'Search for the medicine and pick it from the list.',
            'sku.regex' => 'Use letters, numbers, - and _ only.',
            'sku.unique' => 'You already have a product with this SKU.',
        ], ['sku' => 'SKU']));

        return to_route('products.show', $product->sku);
    }

    public function show(Product $product, Oushodh $oushodh): Response
    {
        try {
            $medicine = $oushodh->medicine($product->oushodh_uuid);

            // Two records were merged: the answer carries the ID to keep.
            if ($medicine->uuid !== $product->oushodh_uuid) {
                $product->update(['oushodh_uuid' => $medicine->uuid]);
            }
        } catch (OushodhUnavailable) {
            $medicine = null;
        }

        return response()
            ->view('products.show', ['product' => $product, 'medicine' => $medicine])
            ->header('Cache-Control', 'private, no-store');
    }
}
