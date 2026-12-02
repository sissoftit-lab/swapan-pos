<div class="row">
	<div class="col-xs-12">
	    <h4>Name : {{ $item->contact->name}}</h4>
	    <h4>Mobile : {{ $item->contact->mobile}}</h4>
	    <h4>Address : <p class="text-muted">
                            @if($item->contact->landmark)
                                {{ $item->contact->landmark }}
                            @endif

                            {{ ', ' . $item->contact->city }}

                            @if($item->contact->state)
                                {{ ', ' . $item->contact->state }}
                            @endif
                            <br>
                            @if($item->contact->country)
                                {{ $item->contact->country }}
                            @endif
                        </p></h4>
		<br/>
	    <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>@lang('messages.date')</th>
                    <th>Ref Number</th>
                    <th>Paid Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{date('d.m.Y',strtotime($item->paid_on))}}</td>
                    <td>{{$item->payment_ref_no}}</td>
                    <td>{{$item->amount}}</td>
                </tr>
                
                <tr> 
                    <th colspan="2"> Total Current Due</th>
                    <th> {{$amount_formated}}</th>
                </tr>
            </tbody>
        </table>
	</div>
</div>


