<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ServiceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\V1\UserResource;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Traits\baseApiResponse;


use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    protected $authService;

     public function __construct(AuthService $authService)
     {
         $this->authService = $authService;
     }

     public function register(RegisterRequest $request)
    {
        $credentials = $request->validated();

        try{
        $this->authService->register($credentials);
        return $this->successResponse(__('registration_success'));

    }
    catch (ValidationException $e) {
        throw $e;
    }


    }



    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();

        try {
            $result = $this->authService->login($credentials);

            return $this->successResponse(__('login_success'), [
                'user' => new UserResource($result['user']),
                'token' => $result['token']
            ]);
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse(__('something_went_wrong'), 500);
        }
    }


    public function sendVerificationCode(Request $request)
    {
        $this->authService->sendVerificationCode($request->email);
        return $this->successResponse(__('verification_code_sent'));

    }


    public function verifyAccount(Request $request)
    {try{
        //$request->validate(['email' => 'required', 'code' => 'required']);
        $message = $this->authService->verifyAccount($request->email, $request->code);
        return response()->json(['message' => $message]);
    }

        catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }

    }

    public function verifyReset( Request $request){

        $request->validate([

            'email' => 'required',
            'code' => 'required'

        ]);
        try{
            return $this->successResponse($this->authService->verifyReset($request->input('email'), $request->input('code')));

        }

        catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }


    }



    public function sendCode(Request $request)
     {
       $email = $request->input('email');
        $this->authService->sendVerificationCode($email);

        return $this->successResponse('Code sent successfully', ['email' => $email]);
     }

    // public function verifyAccount(Request $request)
    // {
    //     $request->validate(['email' => 'required', 'code' => 'required']);

    //     return $this->successResponse($this->authService->verifyAccount($request->input('email'), $request->input('code')));
    // }





    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'new_password' => 'required|min:6|confirmed'
        ]);

        return $this->successResponse($this->authService->resetPassword($request->input('email'), $request->input('new_password')));
    }

     public function logout()
     {
         $user = Auth::user();
         if (!$user) {
             return $this->errorResponse(__('user_not_found'));
         }

        return $this->successResponse($this->authService->logout($user));
     }
}
