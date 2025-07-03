<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\customer;
use App\Models\sale;
use App\Models\loans;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //getting Customer With There Sales and Loans\
        $Customers_With_Relation = customer::withSum('sale as Total_Items_Sold', 'Quantity')
        ->withSum('loan as Total_Items_loaned', 'Quantity')
        ->withSum('sale as Total_Sale_Price', 'Total_Price')
        ->withSum('loan as Total_Loan_Price', 'Total_Price')
        ->with('sale','loan')->get();;

        foreach($Customers_With_Relation as $cus){
            if($cus->Total_Items_Sold==null){
             $cus->Total_Items_Sold=0;
            }
            if($cus->Total_Items_loaned==null){
                $cus->Total_Items_loaned=0;
               }
            if($cus->Total_Sale_Price==null){
                $cus->Total_Sale_Price=0;
               }
            if($cus->Total_Loan_Price==null){
                $cus->Total_Loan_Price=0;
               }
        }
        
        return response()->json($Customers_With_Relation, 200);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //validating
        $request->validate([
            'Customer_Name'=>'required',
            'Customer_Phone'=>'required'
        ]);

        return customer::create($request->all());
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
        $customer=customer::where('id',$id)->first();
        //if we want to check the existance of the record and respond accordingly
        if(is_null($customer)){
            return response()->json(["message"=>'No Customer  Record Found','status'=>404]);
        }else{
            return response()->json(['Record'=>$customer,'status'=>200]);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        
        //
        $customer=customer::where('id',$id)->first();
        $customer->update($request->all());
        return $customer;
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
        $customer=customer::where('id',$id)->first();
        $sold_to_this_customer=sale::where('Customer_ID',$customer->id)->get();
        $loaned_to_this_customer=loans::where('Customer_ID',$customer->id)->get();
        if(!is_null($sold_to_this_customer) && !is_null($loaned_to_this_customer)){
            
            return response()->json(['message'=>'we have some sold or loans based on this customer'], 404);
        }
        else
        {
            return customer::destroy($id);
        }
    }
}
