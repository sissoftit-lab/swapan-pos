@extends('layouts.app')
@section('title', 'Rewards')

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>Rewards
        <small>Manage Rewards</small>
    </h1>
</section>

<!-- Main content -->
<section class="content">

	<div class="box">
        <div class="box-header">
        	<h3 class="box-title"></h3>
    
        	<div class="box-tools">
                <button type="button" class="btn btn-block btn-primary btn-modal" 
                	data-href="{{action('RewardPercentController@create')}}" 
                	data-container=".reward_modal">
                	<i class="fa fa-plus"></i> @lang( 'messages.add' )</button>
            </div>
        </div>
        <div class="box-body">
            <div class="table-responsive">
        	<table class="table table-bordered table-striped text-center">
        		<thead>
        			<tr>
        				<th>Amount</th>
        				<th>Point</th>
                        <th>@lang( 'messages.action' )</th>
        			</tr>
        		</thead>
                <tbody>
                    @foreach($data as $item)
                    <tr>
                        <td>{{$item->amount}}</td>
                        <td>{{$item->percent}}</td>
                        <td>
                            <a class="btn btn-primary btn-xs btn-modal" data-href="{{action('RewardPercentController@edit',[$item->id])}}" data-container=".reward_modal"><i class="fa fa-edit"></i>Edit</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
        	</table>
            </div>
        </div>
    </div>

    <div class="modal fade reward_modal" tabindex="-1" role="dialog" 
    	aria-labelledby="gridSystemModalLabel">
    </div>

</section>
<!-- /.content -->

@endsection
