<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\loans;
use App\Models\sale;
use App\Models\acounttype;
use Illuminate\Support\Facades\DB;

use App\Models\importedproducts;

class LoanController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return loans::with('Products','Customer')->get();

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
              //   //Validating the Request
              $request->validate([
                'Bill_Number'=>'required',
                'Customer_ID'=>'required',
                'Product_ID'=>'required',
                'Quantity'=>'required',
                'Price'=>'required'
              
            ]);
    
            /// checking if the product exist 
            $loan=importedproducts::where('Product_ID',$request->Product_ID)->sum('Available_Quantity');
            if($loan==0||$loan<$request->Quantity){
                return [['message'=>'we dont have this product']];
            }
            else
            {
           $request->Total_Price=$request->Price*$request->Quantity;
        
            //creating the request
            loans::create([
                'Bill_Number'=>$request->Bill_Number,
                'Customer_ID'=>$request->Customer_ID,
                'Product_ID'=>$request->Product_ID,
                'Quantity'=>$request->Quantity,
                'Price'=>$request->Price,
                'Total_Price'=>$request->Total_Price
        ]);
        $imported_products=importedproducts::where('Product_ID',$request->Product_ID)->where('Available_Quantity','>=',$request->Quantity)->get();
    

        if(is_null($imported_products)){
            return ['message'=>'we dont have this product'];
        }
        else
        {
             foreach($imported_products as $prod){
             
                 $Available_Qty=$prod->Available_Quantity-$request->Quantity;
                 $Available_Total=$Available_Qty*$prod->In_Price;
                 $prod->update([
                     'Available_Quantity'=>$Available_Qty,
                     'Available_Total_Price'=>$Available_Total
             ]);
             $Total_Money=loans::where('Bill_Number',$request->Bill_Number)->sum('Total_Price');
             return response()->json(IntVal($Total_Money), 200);
             break;        
         
             
             
         
         
             }
        }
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
        $loaned=loans::where('id',$id)->first();

                    ///  Modifying the New Product Specification
                    $prod=DB::table('importedproducts')
                    ->whereRaw('Product_ID='.$request->Product_ID.' and Available_Quantity >='.$request->Quantity)
                    ->get();
                    if($prod->count('Product_ID')>=1){
                        foreach($prod as $product){
                            importedproducts::where('id',$product->id)->update([
                                "Available_Quantity"=>$product->Available_Quantity-$request->Quantity,
                                "Available_Total_Price"=>($product->Available_Quantity-$request->Quantity)*$product->In_Price,       
                            ]);
                            //    Modifying Ex Product
                            $xprod=importedproducts::where('Product_ID',$loaned->Product_ID)->where('Available_Quantity','<','Quantity')->where('Available_Quantity','>','0')->get();
                            foreach($xprod as $exprod){
                                $total_qty=0;
                                $total_qty=$loaned->Quantity+$exprod->Available_Quantity;
                                
                        
                                    $exprod->update([
                                        'Available_Quantity'=>$exprod->Available_Quantity+$loaned->Quantity,
                                        'Available_Total_Price'=>($exprod->Available_Quantity+$loaned->Quantity)*$exprod->In_Price,
                                                      ]);
                                        break;
                        
                            }
                          
                            break;
                        }
                     
                        
                        //Updating loans
                        loans::where('id',$id)->update($request->all());

                        $newLoaned_Save=loans::where('id',$id)->first();
                        loans::where('id',$id)->update([
                            'Total_Price'=>$newLoaned_Save->Price*$newLoaned_Save->Quantity
                            ]); 
                        //   
                        $Total_Money=loans::where('Bill_Number',$request->Bill_Number)->sum('Total_Price');

                        return response()->json(IntVal($Total_Money));
                    }
                    else
                    {
                        return ['we dont have this much product'];
                    }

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

        //
 
    }
    public function pay($id)
    {
        $to_save_in_sales=loans::where('id',$id)->first();
        sale::create([
            'Bill_Number'=>0,
            'Customer_ID'=>$to_save_in_sales->Customer_ID,
            'Product_ID'=>$to_save_in_sales->Product_ID,
            'Quantity'=>$to_save_in_sales->Quantity,
            'Price'=>$to_save_in_sales->Price,
            'Total_Price'=>$to_save_in_sales->Total_Price
    ]);
    loans::destroy($id);

    $shop_account=acounttype::where('id',1)->first();

    $Total_to_be_add_from_shop_account=$shop_account->Amount_Available+$to_save_in_sales->Price;
    $shop_account->update(['Amount_Available'=>$Total_to_be_add_from_shop_account]);

        return response()->json([$to_save_in_sales,'status'=>'true']);
        
        //
 
    }
    //for getting the last bill number
    public function get_bill()
    {
        //
        $bill_number=loans::max('Bill_Number');
        if(is_null($bill_number)){
            $bill_number=1;
            return response()->json($bill_number, 200);

        }else
        {
            return response()->json(intval($bill_number+1), 200);

        }

    }
}
