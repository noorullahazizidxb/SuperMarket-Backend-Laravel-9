<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\sale;
use App\Models\loans;
use App\Models\importedproducts;
use App\Models\Products;
use App\Models\importedbills;
use App\Models\acounttype;
use Carbon\Carbon;
class SaleController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
        return sale::with('Products','Customer')->get();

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
        $Sale=importedproducts::where('Product_ID',$request->Product_ID)->sum('Available_Quantity');
        if($Sale==0||$Sale<$request->Quantity){
            return [['message'=>'we dont have this product']];
        }
        else
        {
       $request->Total_Price=$request->Price*$request->Quantity;
    
        //creating the request
        sale::create([
            'Bill_Number'=>$request->Bill_Number,
            'Customer_ID'=>$request->Customer_ID,
            'Product_ID'=>$request->Product_ID,
            'Quantity'=>$request->Quantity,
            'Price'=>$request->Price,
            'Total_Price'=>$request->Total_Price
    ]);
        $shop_account=acounttype::where('id',1)->first();

        $Total_to_be_dedducted_from_shop_account=$shop_account->Amount_Available+$request->Price;
        $shop_account->update(['Amount_Available'=>$Total_to_be_dedducted_from_shop_account]);


    //we will now modify our imported product table based on sale table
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
        $Total_Money=sale::where('Bill_Number',$request->Bill_Number)->sum('Total_Price');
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
        $sold=sale::where('id',$id)->first();
        if(is_null($request->Product_ID)){
            if(is_null($request->Quantity)){
                // return ['message'=>'Product_ID is null and Quantity is Null'];
                $sold->update([
                "Price"=>$request->Price,
                "Total_Price"=>$request->Price*$sold->Quantity,
                ]);
                return ["message"=>"Only The Price Is Updated","data"=>$sold];
            }
            else
            {
                // return ['message'=>'Product_ID is null and Quantity is not null'];
                //checking if the Quantity is not greater the the imported products Quantity
                $prod=importedproducts::where('Product_ID',$sold->Product_ID)->get();
                foreach($prod as $product){
                if($product->Quantity>=$request->Quantity){
                    if($request->Quantity>$sold->Quantity){
                        $Available_Quantity=$product->Available_Quantity-($request->Quantity-$sold->Quantity);
                        $Available_Total_Price=$Available_Quantity*$product->In_Price;
                        $product->update(['Available_Quantity'=>$Available_Quantity,
                        'Available_Total_Price'=>$Available_Total_Price
                    ]);
                    sale::where('id',$id)->update($request->all());
                    $newSold_Save=sale::where('id',$id)->first();
                    sale::where('id',$id)->update([
                        'Total_Price'=>$newSold_Save->Price*$request->Quantity
                    ]);
                    return ['message'=>'Available Quantity Has Been increased'];
                        break;
                    
                    }
                    else
                    {
                       $Available_Quantity=$product->Available_Quantity+($sold->Quantity-$request->Quantity);
                       $Available_Total_Price=$Available_Quantity*$product->In_Price;
                       $product->update(['Available_Quantity'=>$Available_Quantity,
                        'Available_Total_Price'=>$Available_Total_Price
                    ]); 
                    sale::where('id',$id)->update($request->all());
                    $newSold_Save=sale::where('id',$id)->first();
                    sale::where('id',$id)->update([
                        'Total_Price'=>$newSold_Save->Price*$request->Quantity
                    ]);
                        return ['message'=>'Available Quantity Has Been decreased'];
                        break;
                      
                    }
                }
                else
                {
                    return ['message'=>'You Cant Enter More Then Available Quantity'];
                }
                }
                return ['data'=>$sold->Product_ID];
            }
            
        }
        else
        {
            if(is_null($request->Quantity)){
             
                ///  Modifying the New Product Specification
                    $prod=importedproducts::where('Product_ID',$request->Product_ID)->get();
                    foreach($prod as $new_prod){
                        if($new_prod->Available_Quantity>=$sold->Quantity){
                        // $new_prod->update([
                        //     "Available_Quantity"=>$new_prod->Available_Quantity-$sold->Quantity,
                        //     "Available_Total_Price"=>($new_prod->Available_Quantity-$sold->Quantity)*$new_prod->In_Price,
                        // ]);
                        importedproducts::where('id',$new_prod->id)->update([
                            "Available_Quantity"=>$new_prod->Available_Quantity-$sold->Quantity,
                            "Available_Total_Price"=>($new_prod->Available_Quantity-$sold->Quantity)*$new_prod->In_Price,
c                        ]);
                      //Modifying the ex Product Specification  
                        $Ex_Prod=importedproducts::where('Product_ID',$sold->Product_ID)->get();
                      foreach($Ex_Prod as $xprod){
                          if(($xprod->Available_Quantity+$sold->Quantity)<=$xprod->Quantity)
                          {
                              $xprod->update([
                                  'Available_Quantity'=>$xprod->Available_Quantity+$sold->Quantity,
                                  'Available_Total_Price'=>($xprod->Available_Quantity+$sold->Quantity)*$xprod->In_Price,
                              ]);
                              sale::where('id',$id)->update($request->all());
                              $newSold_Save=sale::where('id',$id)->first();
                              sale::where('id',$id)->update([
                              'Total_Price'=>$newSold_Save->Price*$newSold_Save->Quantity
                              ]); 
                              break;
                          }   
                      }
                      break;
                        }

                
                    }
                      return ['message'=>'The Product ID Changed Successfully'];
                      
                      
            }
            else
            {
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
                            $xprod=importedproducts::where('Product_ID',$sold->Product_ID)->get();
                            foreach($xprod as $exprod){
                                $total_qty=0;
                                $total_qty=$sold->Quantity+$exprod->Available_Quantity;
                                
                                if($total_qty<=$exprod->Quantity){
                                    $exprod->update([
                                        'Available_Quantity'=>$exprod->Available_Quantity+$sold->Quantity,
                                        'Available_Total_Price'=>($exprod->Available_Quantity+$sold->Quantity)*$exprod->In_Price,
                                                      ]);
                                        break;
                                }

                            }
                          
                            break;
                        }
                     
                        
                        //Updating Sale
                        sale::where('id',$id)->update($request->all());
                        $newSold_Save=sale::where('id',$id)->first();

                        sale::where('id',$id)->update([
                            'Total_Price'=>$newSold_Save->Price*$newSold_Save->Quantity
                            ]); 
                        if($request->Price>=$sold->Price){
                            $shop_account=acounttype::where('id',1)->first();

                            $Total_to_be_added_to_shop_account=$shop_account->Amount_Available+($request->Price-$sold->Price);
                            $shop_account->update(['Amount_Available'=>$Total_to_be_added_to_shop_account]);

                        }else{
                            $shop_account=acounttype::where('id',1)->first();

                            $Total_to_be_dedducted_from_shop_account=$shop_account->Amount_Available-($sold->Price-$request->Price);
                            $shop_account->update(['Amount_Available'=>$Total_to_be_dedducted_from_shop_account]);
  
                        }
                        //      
                        return  ['message','Record Updated Successfully'];
                    }
                    else
                    {
                        return ['we dont have this much product'];
                    }
                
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
    }
    //for getting the last bill number
    public function get_bill()
    {
        //
        $bill_number=sale::max('Bill_Number');
        if(is_null($bill_number)){
            $bill_number=1;
            return response()->json($bill_number, 200);

        }
        else
        {
            return response()->json($bill_number+1, 200);

        }

    }
    public function all_report()
    {
        //
        $over_all_sale=sale::all()->sum('Total_Price');
        $over_all_loans=loans::all()->sum('Total_Price');
        $Total_investments=importedbills::all()->sum('Total_Money');
        $my_investment=importedbills::all()->sum('Total_Paid');
        $companies_stock=importedbills::all()->sum('Total_reminder');
        //over All_Benifits
        $Total_Benifits=0;
        /// finding todays sale for finding todays benifits
        $Todays_Sale=sale::WhereDate('created_at',Carbon::today())->sum('Total_Price');
        $Todays_Loan=loans::WhereDate('created_at',Carbon::today())->sum('Total_Price');

        $Todays_Sales_for_Benifits=sale::WhereDate('created_at',Carbon::today())->get();
        $todays_ben=0;
        $this_months_ben=0;

        
        foreach($Todays_Sales_for_Benifits as $sale){
            $temp=0;
            $imp=0;
            $imp=importedproducts::where('Product_ID',$sale->Product_ID)->avg('In_Price');
            $temp=$sale->Total_Price-$imp;
            $todays_ben+=$temp;
        
        } 

         /// finding this months sale for finding this months  benifits
         $month_sale=sale::WhereBetween('created_at',[Carbon::now()->startOfMonth(),Carbon::now()->endOfMonth(),])->get();
         
         foreach($month_sale as $m_sale){
             $temp=0;
             $imp=0;
             $imp=importedproducts::where('Product_ID',$m_sale->Product_ID)->avg('In_Price');
             $temp=$m_sale->Total_Price-$imp;
             $this_months_ben+=$temp;
            
 
             
 
         } 
 
 


        
        $Over_All_Benifits = Products::withAvg('importedproducts as Avg_In_Price','In_Price')->withSum('sale as Total_Quantity_Sold', 'Quantity')
        ->withSum('sale as Total_Price','Total_Price')->get();
       
       foreach($Over_All_Benifits as $Prod_with_benifit){
           
           if($Prod_with_benifit->Total_Price==null){
            $Prod_with_benifit->Total_Price=0;
            $Prod_with_benifit->Total_Quantity_Sold=0;
           }else{
            $temp_Benifits=($Prod_with_benifit->Total_Price)-($Prod_with_benifit->Total_Quantity_Sold*$Prod_with_benifit->Avg_In_Price);
            
            $Total_Benifits+=$temp_Benifits;
           }
         
       }

        
        
        // for generating data for chart Monthly Sale
         $grouped_for_monthly_sales=DB::table('sales')->WhereBetween('created_at',[Carbon::now()->startOfYear(),Carbon::now()->endOfYear(),])
        ->selectRaw('MONTHNAME(created_at) as Month,sum(Total_Price) as Price')->groupByRaw('MONTHNAME(created_at)')->orderByRaw('Month DESC')->get();
        
        $total_monthly_sales=[];

        // generating loans based on months of the year
          $grouped_for_monthly_loans=DB::table('loans')->WhereBetween('created_at',[Carbon::now()->startOfYear(),Carbon::now()->endOfYear(),])
          ->selectRaw('MONTHNAME(created_at) as Month,sum(Total_Price) as Price')->groupByRaw('MONTHNAME(created_at)')->orderByRaw('Month DESC')->get();
          
        //
          // generating imports based on months of the year
          $grouped_for_monthly_imports=DB::table('importedbills')->WhereBetween('created_at',[Carbon::now()->startOfYear(),Carbon::now()->endOfYear(),])
          ->selectRaw('MONTHNAME(created_at) as Month,sum(Total_Money) as Total_Money')->groupByRaw('MONTHNAME(created_at)')->orderByRaw('Month DESC')->get();
          $total_monthly_imports=[];

       //getting the benifits based on months  in a year
        $grouped=DB::table('sales')->WhereBetween('created_at',[Carbon::now()->startOfYear(),Carbon::now()->endOfYear(),])
        ->selectRaw('Product_ID,MONTHNAME(created_at) as Month,sum(Quantity) as Quantity,sum(Total_Price) as Price')->groupByRaw('MONTHNAME(created_at),Product_ID')->orderByRaw('Month DESC')->get();
        
        $total_benifits_in_a_year=[
            'January'=>0,
            'February'=>0,
            'March'=>0,
            'April'=>0,
            'May'=>0,
            'June'=>0,
            'July'=>0,
            'August'=>0,
            'September'=>0,
            'October'=>0,
            'November'=>0,
            'December'=>0,
        ];
        $monthname=[
            'January',
            'February',
            'March',
            'April',
            'May',
            'June',
            'July',
            'August',
            'September',
            'October',
            'November',
            'December',
        ];

        $total_Imports_Based_On_Monts=[
            'January'=>0,
            'February'=>0,
            'March'=>0,
            'April'=>0,
            'May'=>0,
            'June'=>0,
            'July'=>0,
            'August'=>0,
            'September'=>0,
            'October'=>0,
            'November'=>0,
            'December'=>0,
        ];
        $total_sales_Based_On_Monts=[
            'January'=>0,
            'February'=>0,
            'March'=>0,
            'April'=>0,
            'May'=>0,
            'June'=>0,
            'July'=>0,
            'August'=>0,
            'September'=>0,
            'October'=>0,
            'November'=>0,
            'December'=>0,
        ];             
        $total_loans_Based_On_Monts=[
            'January'=>0,
            'February'=>0,
            'March'=>0,
            'April'=>0,
            'May'=>0,
            'June'=>0,
            'July'=>0,
            'August'=>0,
            'September'=>0,
            'October'=>0,
            'November'=>0,
            'December'=>0,
        ];             
      

        foreach($grouped_for_monthly_sales as $gr){
            

            switch($gr->Month){
                case('January'):
                    
                    $total_sales_Based_On_Monts['January']=$gr->Price;

                        break;
                case('February'):
                    $total_sales_Based_On_Monts['February']=$gr->Price;
                        break;
                case('March'):
                   
                    $total_sales_Based_On_Monts['March']=$gr->Price;
                        break;            
                case('April'):
                   
                    $total_sales_Based_On_Monts['April']=$gr->Price;
                        break;        
                case('May'):
                    
                    $total_sales_Based_On_Monts['May']=$gr->Price;
                        break;
                case('June'):
                    
                    $total_sales_Based_On_Monts['June']=$gr->Price;
                        break;
                case('July'):
                    
                    $total_sales_Based_On_Monts['July']=$gr->Price;
                        break;
                case('August'):
                    
                    $total_sales_Based_On_Monts['August']=$gr->Price;
                        break;            
                case('September'):
                    
                    $total_sales_Based_On_Monts['September']=$gr->Price;
                        break;
                case('October'):
                    
                    $total_sales_Based_On_Monts['October']=$gr->Price;

                        break;                    
                case('November'):
                   
                    $total_sales_Based_On_Monts['November']=$gr->Price;

                    break;
                case('December'):
                    
                    $total_sales_Based_On_Monts['December']=$gr->Price;

                    break;

            }

 
        }
        foreach($grouped_for_monthly_loans as $gr){
            
            switch($gr->Month){
                case('January'):
                    
                    $total_loans_Based_On_Monts['January']=$gr->Price;

                        break;
                case('February'):
                    $total_loans_Based_On_Monts['February']=$gr->Price;
                        break;
                case('March'):
                   
                    $total_loans_Based_On_Monts['March']=$gr->Price;
                        break;            
                case('April'):
                   
                    $total_loans_Based_On_Monts['April']=$gr->Price;
                        break;        
                case('May'):
                    
                    $total_loans_Based_On_Monts['May']=$gr->Price;
                        break;
                case('June'):
                    
                    $total_loans_Based_On_Monts['June']=$gr->Price;
                        break;
                case('July'):
                    
                    $total_loans_Based_On_Monts['July']=$gr->Price;
                        break;
                case('August'):
                    
                    $total_loans_Based_On_Monts['August']=$gr->Price;
                        break;            
                case('September'):
                    
                    $total_loans_Based_On_Monts['September']=$gr->Price;
                        break;
                case('October'):
                    
                    $total_loans_Based_On_Monts['October']=$gr->Price;

                        break;                    
                case('November'):
                   
                    $total_loans_Based_On_Monts['November']=$gr->Price;

                    break;
                case('December'):
                    
                    $total_loans_Based_On_Monts['December']=$gr->Price;

                    break;
                }
            
        }



        foreach($grouped_for_monthly_imports as $gr){
            
            switch($gr->Month){
                case('January'):
                    
                    $total_Imports_Based_On_Monts['January']=$gr->Total_Money;

                        break;
                case('February'):
                    $total_Imports_Based_On_Monts['February']=$gr->Total_Money;
                        break;
                case('March'):
                   
                    $total_Imports_Based_On_Monts['March']=$gr->Total_Money;
                        break;            
                case('April'):
                   
                    $total_Imports_Based_On_Monts['April']=$gr->Total_Money;
                        break;        
                case('May'):
                    
                    $total_Imports_Based_On_Monts['May']=$gr->Total_Money;
                        break;
                case('June'):
                    
                    $total_Imports_Based_On_Monts['June']=$gr->Total_Money;
                        break;
                case('July'):
                    
                    $total_Imports_Based_On_Monts['July']=$gr->Total_Money;
                        break;
                case('August'):
                    
                    $total_Imports_Based_On_Monts['August']=$gr->Total_Money;
                        break;            
                case('September'):
                    
                    $total_Imports_Based_On_Monts['September']=$gr->Total_Money;
                        break;
                case('October'):
                    
                    $total_Imports_Based_On_Monts['October']=$gr->Total_Money;

                        break;                    
                case('November'):
                   
                    $total_Imports_Based_On_Monts['November']=$gr->Total_Money;

                    break;
                case('December'):
                    
                    $total_Imports_Based_On_Monts['December']=$gr->Total_Money;

                    break;

            }
            array_push($total_monthly_imports,$gr->Total_Money);
 
        }

        
        $sum_of_benifits=0;

        foreach($grouped as $gr){
           $imported=importedproducts::where('Product_ID',$gr->Product_ID)->get();
           $in_Price=importedproducts::where('Product_ID',$gr->Product_ID)->avg('In_Price');
            $gr->Total_Ben=$gr->Price-($gr->Quantity*$in_Price);
            switch($gr->Month){
                case('January'):
                    $sum_of_benifits+=$gr->Total_Ben;
                    $total_benifits_in_a_year['January']=$sum_of_benifits;

                        break;
                case('February'):
                    $sum_of_benifits+=$gr->Total_Ben;
                    $total_benifits_in_a_year['February']=$sum_of_benifits;
                        break;
                case('March'):
                    $sum_of_benifits+=$gr->Total_Ben;
                    $total_benifits_in_a_year['March']=$sum_of_benifits;
                        break;            
                case('April'):
                    $sum_of_benifits+=$gr->Total_Ben;
                    $total_benifits_in_a_year['April']=$sum_of_benifits;
                        break;        
                case('May'):
                    $sum_of_benifits+=$gr->Total_Ben;
                    $total_benifits_in_a_year['May']=$sum_of_benifits;
                        break;
                case('June'):
                    $sum_of_benifits+=$gr->Total_Ben;
                    $total_benifits_in_a_year['June']=$sum_of_benifits;
                        break;
                case('July'):
                    $sum_of_benifits+=$gr->Total_Ben;
                    $total_benifits_in_a_year['July']=$sum_of_benifits;
                        break;
                case('August'):
                    $sum_of_benifits+=$gr->Total_Ben;
                    $total_benifits_in_a_year['August']=$sum_of_benifits;
                        break;            
                case('September'):
                    $sum_of_benifits+=$gr->Total_Ben;
                    $total_benifits_in_a_year['September']=$sum_of_benifits;
                        break;
                case('October'):
                    $sum_of_benifits+=$gr->Total_Ben;
                    $total_benifits_in_a_year['October']=$sum_of_benifits;

                        break;                    
                case('November'):
                    $sum_of_benifits+=$gr->Total_Ben;
                    $total_benifits_in_a_year['November']=$sum_of_benifits;

                    break;
                case('December'):
                    $sum_of_benifits+=$gr->Total_Ben;
                    $total_benifits_in_a_year['December']=$sum_of_benifits;

                    break;

            }
        
 
        }
      
       
        $values=['Over_All_Sales'=>$over_all_sale,
        'Over_All_Loans_To_Customers'=>$over_all_loans,
        'Total_Investments'=>$Total_investments,
        'My_Investments'=>$my_investment,
        'Companies_Loan_On_Us'=>$companies_stock,
        'Over_All_Benifits'=>$Total_Benifits,
        'Todays_Sale'=>$Todays_Sale,
        'Todays_Loan'=>$Todays_Loan,
        'Todays_Benifits'=>$todays_ben,
        'This_Months_Benfits'=>$this_months_ben,
        'Todays_Benifits'=>$todays_ben,
        'Monthly_Sales'=>$total_sales_Based_On_Monts,
        'Monthly_Loans'=>$total_loans_Based_On_Monts,
        'Monthly_Imports'=>$total_Imports_Based_On_Monts,
        'Monthly_Benfits'=>$total_benifits_in_a_year,
        'Months'=>$monthname,
    
    
    ];
      
        return response()->json($values,200);


    }
    
}

