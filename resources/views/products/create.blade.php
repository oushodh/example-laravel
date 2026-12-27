<x-layout title="Add a product">
    <h1>Add a product</h1>
    <form class="card pad" method="post" action="{{ route('products.store') }}">
        @csrf
        <div class="field combo" data-search="{{ route('medicines.search') }}">
            <label for="medicine">Medicine</label>
            <input id="medicine" type="text" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="medicine-list" aria-describedby="medicine-status" autocomplete="off" spellcheck="false" maxlength="100">
            <input type="hidden" name="oushodh_uuid" value="{{ old('oushodh_uuid') }}">
            <ul id="medicine-list" role="listbox" aria-label="Medicines" hidden></ul>
            <p class="hint @error('oushodh_uuid') bad @enderror" id="medicine-status" role="status">@error('oushodh_uuid'){{ $message }}@else{{ old('oushodh_uuid') ? 'Your medicine is still picked. Search again to change it.' : 'Type at least 3 letters of a brand, a generic name or a manufacturer.' }}@enderror</p>
            <noscript><p class="hint bad">The search needs JavaScript.</p></noscript>
        </div>
        <x-field name="label" label="Your name for it" hint="Shown in your list and on the product page." maxlength="150" />
        <x-field name="sku" label="SKU" hint="Letters, numbers, - and _." maxlength="50" pattern="[A-Za-z0-9_\-]+" />
        <div class="pair">
            <x-field name="price" label="Your price (Tk)" type="number" min="0" max="9999999" step="0.01" inputmode="decimal" />
            <x-field name="stock" label="Stock" type="number" min="0" max="9999999" step="1" inputmode="numeric" />
        </div>
        <button class="button" type="submit">Save the product</button>
    </form>
</x-layout>
