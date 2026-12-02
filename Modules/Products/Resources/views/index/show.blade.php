@extends('layouts.app')
@section('title', 'Product')

@section('content')
<section class="content-header"><h1>{{ $product->name }}</h1></section>
<section class="content">
    <div class="box"><div class="box-body">
        <p><strong>SKU:</strong> {{ $product->sku }}</p>
        <p><strong>Type:</strong> {{ $product->type }}</p>
        <a href="{{ route('products.module.edit', $product->id) }}" class="btn btn-primary">Edit</a>
        <a href="{{ route('products.module.index') }}" class="btn btn-default">Back</a>
    </div></div>
</section>
@endsection
