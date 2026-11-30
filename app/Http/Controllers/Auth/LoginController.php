<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Services\AuthService;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller{
    private $authService;
    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }
    public function login(Request $req){
     try{
        $rules=[
            'email'=>'required|email',
            'password' => [
                    'required',
                    'string'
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
        $email = $req->input('email');
        $password=$req->input('password');
        $response = $this->authService->login($email,$password);
        if (!$response['authenticated']) {
            return response()->json([
                'success' => false,
                'message' => $response['message'],
            ], 401);
        }
        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => $response,
        ], 200);
     }catch(\Throwable $e){
         \Log::error('login controller', [
            'error' => $e->getMessage()
        ]);
        return response()->json([
                'msg'=>'something went wrong',
                'status'=>500
            ],500);
     }
    }
    public function refresh(Request $request)
    {
        // $this->validate($request, [
        //     'refresh_token' => 'required|string',
        // ]);
        $refreshToken = $request->bearerToken();
        $newJwt = $this->authService->refreshAccessToken($refreshToken);

        if (!$newJwt) {
            return response()->json([
                'success' => false,
                'message' => 'Refresh token is invalid or expired. Please log in again.',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'access_token' => $newJwt,
            'expires_in' => 600,
        ], 200);
    }
}
?>