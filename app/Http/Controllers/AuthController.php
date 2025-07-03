<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\User;
use App\Models\expanse;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    //this function creates users in the DB
    public function register(Request $request)
    {
        //validating the request
        $fields=$request->validate(
            [
                'name'=>'required|string',
                'email'=>'required|string|unique:users,email',
                'password'=>'required|string|confirmed'
            ]
        );
        if(!is_null($request->file('Path'))){
            $Path=$request->file('Path')->store('Users');
            
        $user=User::create(
            [
                'name'=>$fields['name'],
                'email'=>$fields['email'],
                'password'=>bcrypt($fields['password']),
                'Path'=>$Path
    
            ]
            );
            $token=$user->createToken('RizqHalalToken')->plainTextToken;
            $response=[
                'user'=>$user,
                'token'=>$token
            ];
        }else{
              
        $user=User::create(
            [
                'name'=>$fields['name'],
                'email'=>$fields['email'],
                'password'=>bcrypt($fields['password'])
                
    
            ]
            );
            $token=$user->createToken('RizqHalalToken')->plainTextToken;
            $response=[
                'user'=>$user,
                'token'=>$token
            ];
        }
        
        
        return response($response,201);
    }
    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function put(Request $request, $id)
    {
        //if we want to update a record based on multiple conditions
    //     Flight::where('active', 1)
    //   ->where('destination', 'San Diego')
    //   ->update(['delayed' => 1]);
      //if we want to update based on one condition
        
      $fields=$request->validate(
        [
            'name'=>'required|string',
            'email'=>'required|string',
            'password'=>'required|string|confirmed'
        ]
    );
            if(is_null($request->file('Path'))){
                User::where('id', $id)
                ->update([
                    'name'=>$fields['name'],
                    'email'=>$fields['email'],
                    'password'=>bcrypt($fields['password'])
                ]);
        return response()->json(['message'=>'record updated successfully'], 200);

        
            }else
            {
            $Path=$request->file('Path')->store('Users');
            User::where('id', $id)
                ->update([
                    [
                        'name'=>$fields['name'],
                        'email'=>$fields['email'],
                        'password'=>bcrypt($fields['password']),
                        'Path'=>$Path
            
                    ]
                ]);
            return  ['message'=>'record is updated successfully2'];
            }
                 
    }
    public function login(Request $request)
    {
        $fields=$request->validate(
            [
                
                'email'=>'required|string',
                'password'=>'required|string'
            ]
        );

        //getting the input email
        $user=User::where('email',$fields['email'])->first();

        //Checking the Email And Password to Match
        if(!$user ||!Hash::check($fields['password'], $user->password)){
            return response([
                'message'=>'Bad Creds'
            ],401);
        }
        else{
            $token=$user->createToken('RizqHalalToken')->plainTextToken;
            $response=[
                'user'=>$user,
                'token'=>$token
            ];
            return response($response,201);
        }
        
    
    }
    public function get_users(Request $request)
    {
        

        //getting the input email
        

         //getting company With There Sales and Loans
         $users = User::withSum('expanse as Total_Expanse', 'Expanse')->get();
         foreach($users as $user){
             if($user->Total_Expanse==null){
              $user->Total_Expanse=0;
             }
              }
         return response()->json($users, 200);

        
    
    }
    // Logging Out Method
    public function logout(Request $request)
    {
        auth()->user()->tokens()->delete();
        return [
            "message"=>"Logged Out"
        ];
    }
    public function Delete($id)
    {
        $user_expanse=expanse::where('UserName',$id)->count();
        if($user_expanse<=0){
            User::destroy($id);
            return response()->json('Successfully Deleted', 200);
           
        }
        else
        {
           
            return response()->json('sorry this user has some expanse', 404);
        }
        
    }
    

}
