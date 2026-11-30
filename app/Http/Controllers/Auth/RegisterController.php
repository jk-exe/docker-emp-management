<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
class RegisterController extends Controller{
    public function __construct()
    {
        //
    }
    public function save(Request $req){
        $post = $req->all();
        $rules=[
            'email'=>'required|email',
            'password' => [
                    'required',
                    'string',
                    'min:8',
                    'regex:/[A-Z]/',
                    'regex:/[a-z]/',
                    'reges:/[a-zA-Z]'
                    ]
        ];
        $messages=[
            'email.required'=>'email id is required',
            'email.email'=>'must be valid email',
            'password.required'=>'password is required',
            'password.string'=>'must be string',
            'password.min'=>'password should be at least 8 characters long'
        ];
        $validator = Validator::make($req->all(),$rules,$messages);
        if($validator->fails()){
            return response()->json([
                'errors'=>$validator->errors(),
                'status'=>422
            ],422);
        }
        return response()->json(['req'=>$post],200);
    }
}
?>