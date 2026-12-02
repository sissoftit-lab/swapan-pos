<div class="modal-dialog" role="document">
  <div class="modal-content">

    {!! Form::open(['url' => action('RewardPercentController@update', [$reward->id]), 'method' => 'PUT', 'id' => 'category_edit_form' ]) !!}

    <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title">Update Reward Percent</h4>
    </div>

    <div class="modal-body">
      <div class="form-group">
        {!! Form::label('name', __( 'Amount' ) . ':*') !!}
        <input type="number" name="amount" class="form-control" value="{{$reward->amount}}" placeholder="amount">
      </div>

      <div class="form-group">
        {!! Form::label('percent', __( 'Point' ) . ':') !!}
         <input type="number" name="percent" class="form-control" value="{{$reward->percent}}" placeholder="Point">
          
      </div>
    </div>

    <div class="modal-footer">
      <button type="submit" class="btn btn-primary">@lang( 'messages.update' )</button>
      <button type="button" class="btn btn-default" data-dismiss="modal">@lang( 'messages.close' )</button>
    </div>

    {!! Form::close() !!}

  </div><!-- /.modal-content -->
</div><!-- /.modal-dialog -->