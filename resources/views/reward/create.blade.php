<div class="modal-dialog" role="document">
  <div class="modal-content">

    {!! Form::open(['url' => action('RewardPercentController@store'), 'method' => 'post' ]) !!}
    <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title">Add Reward Point</h4>
    </div>

    <div class="modal-body">
      <div class="form-group">
        {!! Form::label('name', __( 'Amount' ) . ':*') !!}
        <input type="number" name="amount" class="form-control" value="0" placeholder="amount">
      </div>

      <div class="form-group">
        {!! Form::label('percent', __( 'Point' ) . ':') !!}
         <input type="number" name="percent" class="form-control" value="0" placeholder="Point">
          
      </div>
    </div>

    <div class="modal-footer">
      <button type="submit" class="btn btn-primary">@lang( 'messages.save' )</button>
      <button type="button" class="btn btn-default" data-dismiss="modal">@lang( 'messages.close' )</button>
    </div>

    {!! Form::close() !!}

  </div><!-- /.modal-content -->
</div><!-- /.modal-dialog -->