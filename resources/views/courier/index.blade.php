@extends('layouts.app')
@section('title', 'Courier')

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>Courier
        <small>Manage Your Courier</small>
    </h1>
    @if(session()->has('message'))
    <div class="alert alert-success">
        {{ session()->get('message')}}
    </div>
    @endif
</section>

<!-- Main content -->
<section class="content">

	<div class="box">
        <div class="box-header">
        	<h3 class="box-title">Courier List</h3>
            	<div class="box-tools">
                    <button type="button" class="btn btn-block btn-primary btn-modal" 
                    	data-href="{{action('CourierController@create')}}" 
                    	data-container=".brands_modal">
                    	<i class="fa fa-plus"></i> @lang( 'messages.add' )</button>
                </div>
        </div>
        <div class="box-body">
                <div class="table-responsive">
            	<table class="table table-bordered table-striped text-center">
            		<thead>
            			<tr>
            				<th>Name</th>
            				<th>@lang( 'messages.action' )</th>
            			</tr>
            		</thead>
                    <tbody>
                        @foreach($items as $item)
                        <tr>
                            <td>{{ $item->name}}</td>
                            <td>
                                <a data-href="{{ route('courier.edit',[$item->id])}}" class="btn btn-primary btn-sm btn-modal" data-container=".brands_modal"><i class="fa fa-edit"></i>Edit</a>

                                <form action="{{ route('courier.destroy', [$item->id]) }}" method="POST">
                                    {{ method_field('DELETE') }}
                                    {{ csrf_field() }}
                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to Delete?')"><i class="fa fa-trash" ></i> Delete</button>
                                </form>

                            </td>
                        </tr>
                        @endforeach
                    </tbody>
            	</table>
                </div>
        </div>
    </div>

    <div class="modal fade brands_modal" tabindex="-1" role="dialog" 
    	aria-labelledby="gridSystemModalLabel">
    </div>

</section>
<!-- /.content -->

@endsection
