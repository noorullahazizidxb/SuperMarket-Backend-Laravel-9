<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\expanse;
use App\Models\acounttype;

class ExpanseController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //getting expanse With There Sales and Loans
        return expanse::with('user','acountype')->get();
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
            'UserName'=>'required',
            'Expanse'=>'required',
            'Description'=>'required',
            'Acount_Type'=>'required'
        
        ]);
        $account_money=acounttype::where('id',$request->Acount_Type)->first();
        if($account_money->Amount_Available>=$request->Expanse){
            $Amount_Available=$account_money->Amount_Available-$request->Expanse;
            $account_money->update(['Amount_Available'=>$Amount_Available]);
            return expanse::create($request->all());
        }
        else
        {
            return response()->json('We Dont Have Much Money in the selected account', 404);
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
        //
        $expanse=expanse::where('id',$id)->first();
        //if we want to check the existance of the record and respond accordingly
        if(is_null($expanse)){
            return response()->json(["message"=>'No expanse  Record Found','status'=>404]);
        }else{
            return response()->json(['Record'=>$expanse,'status'=>200]);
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
        
        //old expanse record
        $old_expanse_record=expanse::where('id',$id)->first();
        //account type
        if($old_expanse_record->Acount_Type==$request->Acount_Type){
        $account_record=acounttype::where('id',$request->Acount_Type)->first();
            $total_money=$account_record->Amount_Available+$old_expanse_record->Expanse;
            if($total_money>$request->Expanse){
                $Amount_Available=$total_money-$request->Expanse;
                $old_expanse_record->update($request->all());   
                $account_record->update(['Amount_Available'=>$Amount_Available]);
                return response()->json('Record Updated Successfully with Status 1',200);

            }
            else
            {
                return response()->json('we dont have this much money in this account',404);
            }
        }
        else{
        $new_account_record=acounttype::where('id',$request->Acount_Type)->first();
        if($new_account_record->Amount_Available>=$request->Expanse){
            $old_account_record=acounttype::where('id',$old_expanse_record->Acount_Type)->first();
        
            $old_account_record->update(
                ['Amount_Available'=>$old_account_record->Amount_Available+$old_expanse_record->Expanse]);
             $new_account_record->update(
                    ['Amount_Available'=>$new_account_record->Amount_Available-$request->Expanse]);
             $old_expanse_record->update($request->all());   
             return response()->json('Record Updated Successfully with Status 1',200); 
        }
        else
        {
            return response()->json('we dont have this much money in this account',404);
        }  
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
        $expanse=expanse::where('id',$id)->first();
        $account_record=acounttype::where('id',$expanse->Acount_Type)->first();
        $account_record->update(
            ['Amount_Available'=>$account_record->Amount_Available+$expanse->Expanse]);
        expanse::destroy($id);
        return ['message'=>'This Record is Deleted',$expanse];
        
    }
}
