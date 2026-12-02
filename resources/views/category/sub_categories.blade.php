<div class="modal-dialog" role="document">
    <div class="modal-content">
        <div class="panel panel-default">
            <div class="panel-heading">Sub Categories of {{$parent_name->name}}:</div>
            <div class="form-group">
                <table id="myTable" class=" table order-list">
                    <thead>
                        <tr>
                            <td>Category</td>
                            <td>Category Code</td>
                            <th> Action</th>
                        </tr>
                    </thead>
                   <tbody>
                    @foreach($sub_categories as $sub_category)
                    <tr data-category_id="{{ $sub_category->id }}">
                        <td class="show_td name"> {{$sub_category->name}}  </td>
                        <td class="show_td code"> {{$sub_category->short_code ??'null'}} </td>
                        
                        <td class="hide_td"> <input type="text" class="form-control name" value="{{$sub_category->name}}"/>  </td>
                        <td class="hide_td"> <input type="text" class="form-control code" value="{{$sub_category->short_code ??''}}"/> </td>
                        
                        <td class="hide_td"> 
                            <a class="btn btn-sm btn-success update_sub"> Update</a>
                        </td>
                        
                        <td class="show_td"> 
                            <a class="btn btn-sm btn-primary sub_edit"> Edit</a>
                        </td>
                        
                    </tr>
                    @endforeach
                   </tbody>
                   
                </table>  
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang( 'messages.close' )</button>
            </div>
                
            </div>
        </div>
    </div>
</div>


<style>
    .hide_td{
        
        display:none;
    }
</style>