@extends('layouts.app')
@section('title', 'Products')

@section('content')
<section class="content-header">
    <h1>Products <small>module</small></h1>
</section>

<section class="content">
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="box">
        <div class="box-header">
            <form method="GET" action="{{ route('products.module.index') }}" class="form-inline">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Name or SKU">
                <button class="btn btn-primary">Search</button>
            </form>
            <a href="{{ route('products.module.create') }}" class="btn btn-success pull-right">Add product</a>
        </div>

        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr><th>Name</th><th>SKU</th><th>Type</th><th>Actions</th></tr>
                </thead>
                <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td><a href="{{ route('products.module.show', $product->id) }}">{{ $product->name }}</a></td>
                        <td>{{ $product->sku }}</td>
                        <td>{{ $product->type }}</td>
                        <td>
                            <a href="{{ route('products.module.edit', $product->id) }}" class="btn btn-xs btn-primary">Edit</a>
                            <form method="POST" action="{{ route('products.module.destroy', $product->id) }}" style="display:inline">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-xs btn-danger" onclick="return confirm('Delete this product?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">No products found.</td></tr>
                @endforelse
                </tbody>
            </table>
            {{ $products->links() }}
        </div>
    </div>
</section>
@endsection
