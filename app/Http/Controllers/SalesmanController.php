<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\importedbills;
use App\Models\salesman;
use App\Models\Products;

class SalesmanController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //getting salesman With There Sales and Loans
        $salesman_With_Relation = salesman::withSum('importedbills as Total_Contract_Amount', 'Total_Money')
        ->withSum('importedbills as Total_Paid', 'Total_Paid')
        ->withSum('importedbills as Total_Loans', 'Total_reminder')
        ->with('companies','importedbills')->get();
        foreach($salesman_With_Relation as $saler){
            if($saler->Total_Contract_Amount==null){
             $saler->Total_Contract_Amount=0;
            }
            if($saler->Total_Paid==null){
                $saler->Total_Paid=0;
               }
            if($saler->Total_Loans==null){
                $saler->Total_Loans=0;
               }
            }
        return response()->json($salesman_With_Relation, 200);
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
            'Sales_Man_Name'=>'required',
            'Company_Id'=>'required',
            'Phone_Numbers'=>'required',
        ]);

          
            return salesman::create($request->all());
        
    

            


    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $salesman=salesman::where('id',$id)->first();
        //if we want to check the existance of the record and respond accordingly
        if(is_null($salesman)){
            return response()->json(["message"=>'No salesman  Record Found','status'=>404]);
        }else{
            return response()->json(['Record'=>$salesman,'status'=>200]);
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
        $salesman=salesman::where('id',$id)->first();
        
        
            return $salesman->update($request->all());

    
                
            
        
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
        $salesman=salesman::where('id',$id)->first();
        if(importedbills::where('Sales_Man_ID',$id)->exists()){
         return response()->json(['message'=>'We Have Some BILLS Saved on this salesman!'], 404);

        }
        else
        {
            salesman::destroy($id);
            return response()->json(['message'=>'record is deleted successfully!'], 200);

        }
       
        
    }
}
