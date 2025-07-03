<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\importedbills;
use App\Models\importedproducts;
use App\Models\acounttype;

class Imported_BillController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
        return importedbills::with('importedproducts','acountype')->get();
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //validating the request
        $request->validate([
            'Bill_ID'=>'required',
            'Company_ID'=>'required',
            'Sales_Man_ID'=>'required',
            'Total_Paid'=>'required',
            'Acount_Type'=>'required'
          
        ]);
        $Paid=$request->Total_Paid;

    

        $account_Type=acounttype::where('id',$request->Acount_Type)->first();
        if($account_Type->Amount_Available>=$Paid){

        $prod=importedproducts::where('Bill_ID',$request->Bill_ID)->get();
        if(importedbills::where('Bill_ID',$request->Bill_ID)->exists()){
            return response()->json(["message"=>"we already have this bill number","status"=>404]);

        }
        else
        {
            if(is_null($prod))
            {
                return response()->json(["message"=>"we dont have any products based on this Bill ID","status"=>404]);
    
            }
            else
            {
                $request->Total_Money=importedproducts::where('Bill_ID',$request->Bill_ID)->sum('Total_Price');
                if($request->Total_Money>=$request->Total_Paid){
                    $request->Total_reminder=$request->Total_Money-$request->Total_Paid;
                    $account_Type->update(['Amount_Available'=>$account_Type->Amount_Available-$Paid]);
                    return importedbills::create([
                        'Bill_ID'=>$request->Bill_ID,
                        'Company_ID'=>$request->Company_ID,
                        'Sales_Man_ID'=>$request->Sales_Man_ID,
                        'Total_Money'=>$request->Total_Money,
                        'Total_Paid'=>$request->Total_Paid,
                        'Total_reminder'=>$request->Total_reminder,
                        'Acount_Type'=>$request->Acount_Type,
                        'Deleted_BY'=>''
                ]);
                }else{
                    return ['message'=>'You Can Not Pay More then Bill Total Price!'];
                }
                
              
                //creating the request
                
            }  
        }
        
    }else{
        return  response()->json('We Dont Have Enough Cash In this Account Please Select Another Account', 404);

    }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        return importedbills::where('Bill_ID',$id)->with('importedproducts')->first();
        //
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
        $bill=importedbills::where('id',$id)->first();
        //
        $Paid=$request->Total_Paid;

        $reminder=$bill->Total_Money-$Paid;
        $reminder_for_account_type=0;
        $account_Type=acounttype::where('id',$bill->Acount_Type)->first();
        if($account_Type->Amount_Available>=$reminder){

            if(is_null($request->Total_Paid)){
                if(!is_null($request->Bill_ID)){
                    importedproducts::where('Bill_ID',$bill->Bill_ID)->update([
                        'Bill_ID'=>$request->Bill_ID
                        ]
                    );     
               }
                importedbills::where('id',$id)->update($request->all());
                return response()->json(['message'=>'Your Bill is Updated Successfully'], 200);
            }
            else
            {
                
    
                if($Paid<=$bill->Total_Money){
                    if(!is_null($request->Bill_ID)){
                         importedproducts::where('Bill_ID',$bill->Bill_ID)->update([
                             'Bill_ID'=>$request->Bill_ID
                             ]
                         );     
                    }
                    importedbills::where('id',$id)->update($request->all());
                    importedbills::where('id',$id)->update([
                        'Total_Paid'=>$Paid,
                        'Total_reminder'=>$reminder
                    ]);
                    if($Paid>=$bill->Total_Paid){
                        $reminder_for_account_type=$Paid-$bill->Total_Paid;
                        $account_Type->update(['Amount_Available'=>$account_Type->Amount_Available-$reminder_for_account_type]);
            
                    }
                    else
                    {
                        $reminder_for_account_type=$bill->Total_Paid-$Paid;
                        $account_Type->update(['Amount_Available'=>$account_Type->Amount_Available+$reminder_for_account_type]);
                        
                    }
                 
                    return [
                        'message'=>'Bill Updated Successfully And Your Total Reminder is'.$reminder,
                        
                    ];
    
                }else{
                    return [
                        'message'=>'The Paid Can not be Greather then the Total Money'
                    ];
                }
                
            }
        }else{
            return  response()->json('We Dont Have Enough Cash In this Account', 404);
        }
        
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
    }
}
