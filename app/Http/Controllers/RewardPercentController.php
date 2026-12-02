<?php

namespace App\Http\Controllers;

use App\Models\RewardPercent;
use App\Models\Contact;
use Illuminate\Http\Request;

class RewardPercentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $data=RewardPercent::all();
        return view('reward.index', compact('data'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('reward.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        RewardPercent::create(['amount'=>$request->amount,'percent'=>$request->percent]);
        return back();
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\RewardPercent  $rewardPercent
     * @return \Illuminate\Http\Response
     */
    public function show(RewardPercent $rewardPercent)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\RewardPercent  $rewardPercent
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $reward=RewardPercent::find($id);
        return view('reward.edit',compact('reward'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\RewardPercent  $rewardPercent
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $data=RewardPercent::find($id);
        $data->amount=$request->amount;
        $data->percent=$request->percent;
        $data->save();
        return back();
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\RewardPercent  $rewardPercent
     * @return \Illuminate\Http\Response
     */
    public function destroy(RewardPercent $rewardPercent)
    {
        //
    }


    public function getCustomerReward(){

        $customer_id=request()->customer_id;

        $contact = Contact::findOrFail($customer_id);

        return response()->json([
            'contact' => $contact,
        ]);

    }
}
