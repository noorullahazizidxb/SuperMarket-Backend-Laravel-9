<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\acounttype;
use App\Models\importedbills;

class AccountTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //getting acounttype With There Sales and Loans relationship 
        $Account_Type_With_Relation = acounttype::withSum('importedbills as Total_Money_Based_On_This_Account', 'Total_Money')
        ->withSum('importedbills as Total_Paid_Based_On_This_Account', 'Total_Paid')
        ->withSum('importedbills as Total_Reminderr_Based_On_This_Account', 'Total_reminder')
        ->withSum('expanse as Total_Expanse', 'expanse')
        ->with('importedbills')->get();
        foreach($Account_Type_With_Relation as $account){
            if($account->Total_Money_Based_On_This_Account==null){
             $account->Total_Money_Based_On_This_Account=0;
            }
            if($account->Total_Expanse==null){
                $account->Total_Expanse=0;
               }
            if($account->Total_Paid_Based_On_This_Account==null){
                $account->Total_Paid_Based_On_This_Account=0;
               }
            if($account->Total_Reminderr_Based_On_This_Account==null){
                $account->Total_Reminderr_Based_On_This_Account=0;
               }
            }
        return response()->json($Account_Type_With_Relation, 200);
    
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
            'Acount_Name'=>'required',
        ]);
        //creating the account type 
        return acounttype::create($request->all());
    
        


    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //geting the record with the id that is passed as parameter
        $acounttype=acounttype::where('id',$id)->first();
        //if we want to check the existance of the record and respond accordingly
        if(is_null($acounttype)){
            return response()->json(["message"=>'No acounttype  Record Found','status'=>404]);
        }else{
            return response()->json(['Record'=>$acounttype,'status'=>200]);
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
        //find the account type
        $acounttype=acounttype::where('id',$id)->first();
            //updating the account type
            $acounttype->update($request->all());
            //returning the record 
            return $acounttype;
        
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //finding the record based on the id passed as a parameter
        $acounttype=acounttype::where('id',$id)->first();
        //we cant delete the account type with id==1 becuase it's پول نقد دوکان  
        //so if the user tryies to delete that account type the Laravel will not let it to be done
        //checking if the user requested to delete the پول نقد دوکان or a record with expanse 
        if(importedbills::where('Acount_Type',$id)->exists()||$id==1 || expanse::where('Acount_Type',$id)->exists()){
        return response()->json(['message'=>'sorry but we have some bills based on this account'], 404);

        }
        else
        {
            acounttype::destroy($id);
            return response()->json(['message'=>'This Record is Deleted',$acounttype], 200);
        }
       
        
    }
}
