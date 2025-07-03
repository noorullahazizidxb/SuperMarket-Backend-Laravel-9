<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Products;
use App\Models\importedproducts;
use App\Models\loans;
use App\Models\sale;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //Retrieving All the Records
        //the below code will sum a column of a relation
        $Products_With_Avialable_Quantity = Products::withSum('importedproducts as Available', 'Available_Quantity')->get();
        $Products_With_Sold = Products::withSum('sale as Sold', 'Quantity')->get();

        
        $Products_With_Loaned = Products::withSum('loan as Loaned', 'Quantity')->get();


    
       $data=Products::with('importedproducts','sale','loan')->get();
       foreach($Products_With_Avialable_Quantity as $Prod){
           if($Prod->Available==null){
            $Prod->Available=0;
           }
       }
       return response()->json(['Available'=>$Products_With_Avialable_Quantity,'Sold'=>$Products_With_Sold,'Loaned'=>$Products_With_Loaned,'All_Relation'=>$data]);
        
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
        //if we want to create by attributes
        // $flight = Flight::create([
        //     'name' => 'London to Paris',
        // ]);

        //validating the request
        $request->validate([
            'Product_Name'=>'required',
            'Sale_Price'=>'required',
            'Product_Description'=>'required'
        ]);

        //checking that file exists or not
        if(is_null($request->file('Path'))){
            return Products::create($request->all());
        }
        else
        {
            $Path=$request->file('Path')->store('Products');
            // $fileName=$request->file('Path')->hashName();
            return Products::create(
                [
                    'Product_Name'=>$request->Product_Name,
                    'Product_Description'=>$request->Product_Description,
                    'Sale_Price'=>$request->Sale_Price,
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
        //for finding the record
        $product=Products::where('id',$id)->first();
        //if we want to check the existance of the record and respond accordingly
        if(is_null($product)){
            return response()->json(["message"=>'No Record Found','status'=>404]);
        }else{
            return response()->json(['Record'=>$product,'status'=>200]);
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
        //if we want to update a record based on multiple conditions
    //     Flight::where('active', 1)
    //   ->where('destination', 'San Diego')
    //   ->update(['delayed' => 1]);
      //if we want to update based on one condition
        
        if(is_null($request->Deleted_BY)){
            if(is_null($request->file('Path'))){
                Products::where('id', $id)
                ->update([
                    'Product_Name'=>$request->Product_Name,
                    'Product_Description'=>$request->Product_Description,
                    'Sale_Price'=>$request->Sale_Price,
                ]);
            return  ['message'=>$request->Product_Description];

    
            }else
            {
            $Path=$request->file('Path')->store('Products');
            Products::where('id', $id)
                ->update([
                    'Product_Name'=>$request->Product_Name,
                    'Product_Description'=>$request->Product_Description,
                    'Sale_Price'=>$request->Sale_Price,
                    'Path'=>$Path
                ]);
            return  ['message'=>'record is updated successfully2'];
            }
            
        }else{
            return Products::where('id',$id)
            ->update(['Deleted_BY' => $request->Deleted_BY]);
            return  ['message'=>'record is updated successfully3'];

        }
     
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request,$id)
    {
        //
        
        // return Products::where('id',$id)->update('');

        $sales_based_on_this_prod_id=sale::where('Product_ID',$id)->first();
        $loans_based_on_this_prod_id=loans::where('Product_ID',$id)->first();
        $imports_based_on_this_prod_id=importedproducts::where('Product_ID',$id)->sum('Available_Quantity');
        if(is_null($sales_based_on_this_prod_id) || is_null($loans_based_on_this_prod_id) && $imports_based_on_this_prod_id=0){
        //  Products::destroy($id);
        
          return response()->json(['message'=>`product deleted successfully`], 200);
            
        }
        else
        {
            return response()->json(['message'=>'we have some sales or loans or Imports based on this product'], 404);
        }
        
    }
}
