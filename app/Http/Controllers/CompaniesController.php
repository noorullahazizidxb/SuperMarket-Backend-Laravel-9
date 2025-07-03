<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\company;
use App\Models\importedbills;
class CompaniesController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //getting company With There Sales and Loans
        $Companies_With_Relation = company::withSum('importedbills as Total_Contract_Amount', 'Total_Money')
        ->withSum('importedbills as Total_Paid', 'Total_Paid')
        ->withSum('importedbills as Total_Loans', 'Total_reminder')
        ->with('Salesman','importedbills')->get();
        foreach($Companies_With_Relation as $com){
            if($com->Total_Contract_Amount==null){
             $com->Total_Contract_Amount=0;
            }
            if($com->Total_Paid==null){
                $com->Total_Paid=0;
               }
            if($com->Total_Loans==null){
                $com->Total_Loans=0;
               }
            }
        return response()->json($Companies_With_Relation, 200);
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
            'Company_Name'=>'required',
            'Phone_Numbers'=>'required',
            'Com_Info'=>'required',
        
        ]);

          //checking that file exists or not
          if(is_null($request->file('Path'))){
            return company::create($request->all());
        }
        else
        {
             $Path=$request->file('Path')->store('Companies');
            
            return company::create(
                [
                    'Company_Name'=>$request->Company_Name,
                    'Phone_Numbers'=>$request->Phone_Numbers,
                    'Com_Info'=>$request->Com_Info,
                    'Path'=>$Path
                ]
            );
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
        $company=company::where('id',$id)->first();
        //if we want to check the existance of the record and respond accordingly
        if(is_null($company)){
            return response()->json(["message"=>'No company  Record Found','status'=>404]);
        }else{
            return response()->json(['Record'=>$company,'status'=>200]);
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
        $company=company::where('id',$id)->first();
        if(is_null($request->file('Path'))){
            $company->update($request->all());
            return $company;
        }
        else
        {
            $Path=$request->file('Path')->store('Companies');
        
            $company->update($request->all());
            company::where('id',$id)->update([
                'Path'=>$Path,
            ]);
            return $company;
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
        $company=company::where('id',$id)->first();
        if(importedbills::where('Company_ID',$id)->exists()){
        return ['message'=>'We Have Some BILLS Saved on this Company!'];

        }
        else
        {
            company::destroy($id);
            return ['message'=>'This Record is Deleted',$company];
        }
       
        
    }
}
