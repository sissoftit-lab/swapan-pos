@extends('layouts.app')
@section('title', 'Edit product')

@section('content')
<section class="content-header"><h1>Edit product</h1></section>
<section class="content">
<div class="box"><div class="box-body">
    <form method="POST" action="{{ route('products.module.update', $product->id) }}">
        @csrf
        @method('PUT')
        @include('products::form._fields')
        <button class="btn btn-primary">Update</button>
    </form>
</div></div>
</section>
@endsection
