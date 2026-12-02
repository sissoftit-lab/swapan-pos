<div class="form-group">
    <label for="name">Name</label>
    <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $product->name ?? '') }}" required>
</div>
<div class="form-group">
    <label for="sku">SKU</label>
    <input type="text" id="sku" name="sku" class="form-control" value="{{ old('sku', $product->sku ?? '') }}">
</div>
<div class="form-group">
    <label for="type">Type</label>
    <select id="type" name="type" class="form-control">
        @foreach (['single', 'variable', 'combo'] as $t)
            <option value="{{ $t }}" @selected(old('type', $product->type ?? 'single') === $t)>{{ ucfirst($t) }}</option>
        @endforeach
    </select>
</div>
