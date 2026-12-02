@extends('layouts.app')
@section('title', 'Add product')

@section('content')
<section class="content-header"><h1>Add product</h1></section>
<section class="content">
<div class="box"><div class="box-body">
    <form method="POST" action="{{ route('products.module.store') }}">
        @csrf
        @include('products::form._fields')
        <button class="btn btn-primary">Save</button>
    </form>
</div></div>
</section>
@endsection
