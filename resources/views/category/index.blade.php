@extends('layouts.app')
@section('title', 'Categories')

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>@lang( 'category.categories' )
        <small>@lang( 'category.manage_your_categories' )</small>
    </h1>
    <!-- <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Level</a></li>
        <li class="active">Here</li>
    </ol> -->
</section>

<!-- Main content -->
<section class="content">

	<div class="box">
        <div class="box-header">
        	<h3 class="box-title">@lang( 'category.manage_your_categories' )</h3>
            @can('category.create')
        	<div class="box-tools" style="display: inline-flex;">
                <button type="button" class="btn btn-primary btn-modal" 
                	data-href="{{action('CategoryController@create')}}" 
                	data-container=".category_modal" data-is_parent="1">
                	<i class="fa fa-plus"></i> Add Category</button>

                <button type="button" class="btn btn-primary btn-modal" 
                    data-href="{{action('CategoryController@create')}}" 
                    data-container=".sub_category_modal" data-is_parent="0" style="margin-left: 10px;">
                    <i class="fa fa-plus"></i> Add Subcategory</button>
            </div>
            @endcan
        </div>
        <div class="box-body">
            @can('category.view')
            <div class="table-responsive">
        	<table class="table table-bordered table-striped" id="category_table">
        		<thead>
        			<tr>
        				<th>@lang( 'category.category' )</th>
        				<th>@lang( 'category.code' )</th>
                        <th>@lang( 'messages.action' )</th>
        			</tr>
        		</thead>
        	</table>
            </div>
            @endcan
        </div>
    </div>

    <div class="modal fade category_modal" tabindex="-1" role="dialog" 
    	aria-labelledby="gridSystemModalLabel">
    </div>

    <div class="modal fade sub_category_modal" tabindex="-1" role="dialog" 
        aria-labelledby="gridSystemModalLabel">
    </div>

</section>
<!-- /.content -->

@endsection


@section('javascript')
<script type="text/javascript">

    $('.category_modal').on('shown.bs.modal', function () {
        
        $(document).on('click','.sub_edit', function(){
           
           let $row=$(this).closest('tr');
           $row.find('td.hide_td').show();
           $row.find('td.show_td').hide();
            
        });
        
        $('.update_sub').on('click', function() {
            
            let $row=$(this).closest('tr');
            let name=$row.find('td input.name').val();
            let code=$row.find('td input.code').val();
            
            let category_id=$row.data('category_id');
            $.ajax({
                url: "{{ route('sub_categories_update')}}",
                type: 'GET',
                data:{category_id,name,code},
                success: function(res) {
                    toastr.success(res.msg);
                    $row.find('td.hide_td').hide();
                    $row.find('td.show_td').show();
           
           
                    $row.find('td.name').text(name);
                    $row.find('td.code').text(code);
           
                },
                error: function(xhr, status, error) {
                    alert('Error: ' + error);
                }
            });
        });

    });



</script>
@endsection
