<?php

namespace App\Http\Controllers;
use App\Models\importedproducts;
use App\Models\Products;
use App\Models\importedbills;
use Illuminate\Http\Request;

class Imported_ProductsController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return importedproducts::with('Products')->get();
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //Validating the Request
        $request->validate([
            'Bill_ID'=>'required',
            'Product_ID'=>'required',
            'Quantity'=>'required',
            'Total_Price'=>'required',
          
        ]);
        if(importedbills::where('Bill_ID',$request->Bill_ID)->exists()){
            return response()->json(["message"=>"we already have this bill number","status"=>404]);

        }else{
        $request->In_Price=$request->Total_Price/$request->Quantity;
        $request->Available_Quantity=$request->Quantity;
        $request->Available_Total_Price=$request->Quantity*$request->In_Price;
        //creating the request
    importedproducts::create([
            'Bill_ID'=>$request->Bill_ID,
            'Product_ID'=>$request->Product_ID,
            'Quantity'=>$request->Quantity,
            'In_Price'=>$request->In_Price,
            'Total_Price'=>$request->Total_Price,
            'Available_Quantity'=>$request->Available_Quantity,
            'Available_Total_Price'=>$request->Available_Total_Price,
            'Deleted_BY'=>''
    ]);
    $Total_Bill_ID_Price=importedproducts::where('Bill_ID',$request->Bill_ID)->sum('Total_Price');
    return ['Total_Price'=>$Total_Bill_ID_Price];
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
        $checkExist=importedproducts::where('id',$id)->first();
        if(is_null($checkExist)){
            return response()->json(["message"=>"we couldnt find any product","status"=>404]);
        }
        else{
            $prod=importedproducts::where('id',$id)->with('Products')->get();
            return $prod;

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
     $prod=importedproducts::where('id',$id)->first();
        if(is_null($prod)){

        }
        else
        {
            if($prod->Available_Quantity==$prod->Quantity)
              {
                  importedproducts::where('id',$id)->update($request->all());
                  $produpdated=importedproducts::where('id',$id)->first();
                  $produpdated->update([
                      'In_Price'=>$produpdated->Total_Price/$produpdated->Quantity,
                      'Available_Quantity'=>$produpdated->Quantity,
                      'Available_Total_Price'=>$produpdated->Total_Price,
                  ]);
                  ///Now we are finding the sum of the total price of the Bill_ID in imported Product and we will put it in the bills table
                  $Total_Money_Of_Imported_Products=importedproducts::where('Bill_ID',$produpdated->Bill_ID)->sum('Total_Price');
                  //Now we Should Update Bill Table According to this Table
                  $Bill=importedbills::where('Bill_ID',$produpdated->Bill_ID)->first();
                  if($Total_Money_Of_Imported_Products<$Bill->Total_Paid){
                      $Bill->Total_Paid=$Total_Money_Of_Imported_Products;
                    $Bill->update([
                        'Total_Money'=>$Total_Money_Of_Imported_Products,
                        'Total_Paid'=>$Bill->Total_Paid,
                        'Total_reminder'=>$Total_Money_Of_Imported_Products-$Bill->Total_Paid
                    ]);    
                  }else{
                    $Bill->update([
                        'Total_Money'=>$Total_Money_Of_Imported_Products,
                        'Total_reminder'=>$Total_Money_Of_Imported_Products-$Bill->Total_Paid
                    ]);
                  }

                  
                  $Final_BillRecord=importedbills::where('Bill_ID',$produpdated->Bill_ID)->with('companies','salesman')->get();
                  
                  return response()->json(['Final_Bill_Table'=>$Final_BillRecord], 200);
                  }
              
                  else
                  {
                    
                        return ['message'=>'you can not update this record becuase its sold' ];
                          
                
                  }
        }
   
         ///checking if the user wants to change the quantity of a sold product or not 
         /// it will give error if the user wants to update the quantity of a sold product
    //   
     }
    
     
    

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $prod=importedproducts::where('id',$id)->first();

        if(is_null($prod))
        {
            return response()->json(["message"=>"Record Not Found","status",404]);
        }
        else
        {
            $Bills=importedbills::where('Bill_ID',$prod->Bill_ID)->first();
            if($prod->Quantity==$prod->Available_Quantity && $Bills->Total_reminder==0){
                importedproducts::destroy($id);
                $Total_Money=importedproducts::where('Bill_ID',$prod->Bill_ID)->sum('Total_Price');
                $Total_Paid=$Bills->Total_Paid-$prod->Total_Price;


                importedbills::where('Bill_ID',$prod->Bill_ID)->update([
                    'Total_Money'=>$Total_Money,
                    'Total_Paid'=>$Total_Paid,
                ]);
                return ['Product Deleted Successfully']; 
            }else{
                return ['You Can not Delete This Product Product Becuase You Have Sold It or the reminder is not zero'];
            }
            
        }
        //
        
    }
}
