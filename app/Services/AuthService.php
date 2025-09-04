<?php

namespace app\Services;

use App\Exceptions\ServiceException;
use App\Helpers\FileHelper;
use App\Http\Middleware\TransactionMiddleware;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use App\Models\UserOtp;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\VerifactionEmail;
use App\Traits\baseApiResponse;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class AuthService
{
    use baseApiResponse;

    
    public function register($data)
    {
        $data['phone'] = convert_to_english($data['phone']);
        $data['password'] = Hash::make($data['password']);

        if (isset($data['image'])) {
            $data['image'] = FileHelper::uploade('users', $data['image']);
        }

        $user = User::create($data);
        $memberRole = Role::query()->where('name', 'member')->first();
        $user->assignRole($memberRole);

        $permissions = $memberRole->permissions()->pluck('name')->toArray();
        $user->givePermissionTo($permissions);

        $user->load('roles', 'permissions');
        $user = User::query()->find($user['id']);
        $user = $this->appendRolesAndPermissions($user);

       // $this->sendVerificationCode($user->email);
    }

    private function appendRolesAndPermissions($user)
    {
        $roles = [];
        foreach ($user->roles as $role) {
            $roles[] = $role->name;
        }
        unset($user['roles']);
        $user['roles'] = $roles;
        $permissions = [];
        foreach ($user->permissions as $permission) {
            $permissions[] = $permission->name;
        }
        unset($user['permissions']);
        $user['permissions'] = $permissions;

        return $user;
    }

    public function login(array $data)
    {
        if (!Auth::attempt(['email' => $data['email'], 'password' => $data['password']])) {
            throw new ServiceException(__('invalid_credentials'), 401);
        }

        $user = User::where('email', $data['email'])->firstOrFail();

        if (!$user->is_active) {
            throw new ServiceException(__('account_inactive'), 403);
        }

        // if (is_null($user->email_verified_at)) {
        //     throw new ServiceException(__('please_verify_your_account'), 403);
        // }

        $user = $this->appendRolesAndPermissions($user);
        $token = $user->createToken($user->email)->plainTextToken;

        if (isset($data['device_token'])) {
            $user->update(['device_token' => $data['device_token']]);
        }

        return [
            'user' => $user,
            'token' => $token
        ];
    }


    public function sendVerificationCode($email)
    {
        $code = mt_rand(1000, 9999);
        $existingCode = UserOtp::where('email', $email)->first();

        if ($existingCode) {
            $existingCode->delete();
        }

        $expire_at = Carbon::now()->addMinutes(5)->toDateTimeString();
        UserOtp::create([
            'email' => $email,
            'code' => $code,
            'expire_at' => $expire_at
        ]);

        Mail::to($email)->send(new VerifactionEmail($email, $code));
    }

    public function verifyAccount($email, $code)
    {
        $otp = $this->checkCode($email, $code);
        $user = User::where('email', $email)->first();

        if (!$user) {
            throw new \Exception(__('user_not_found'), 404);
        }

        $user->email_verified_at = now();
        $user->save();
        $otp->delete();

        return __('account_verfied_success');
    }

    public function verifyReset($email, $code)
    {
        $otp = $this->checkCode($email, $code);
        $otp->delete();

        return [
            __('code_checked_success'),
            'email' => $email

        ];
    }


    private function checkCode($email, $code)
    {
        $otp = UserOtp::where('email', $email)->where('code', $code)->first();

        if (!$otp) {
            throw new \Exception('Invalid verification code.');
        }
        // $expire_at = $otp->expire_at;


        if ($otp->expire_at < Carbon::now()) {
            throw new \Exception('Verification code has expired.');
        }

        return $otp;
    }

    // public function sendCode($email)
    // {
    //     return $this->successResponse('success', ['email' => $this->sendVerificationCode($email), 'email' => $email]);
    // }

    public function resetPassword($email, $new_password)
    {
        $user = User::where('email', $email)->first();
        $user->password = Hash::make($new_password);
        $user->save();

        return __('password_updated_successfully');
    }

    public function logout($user)
    {
        $user->currentAccessToken()->delete();
        return __('logout_successfully');
    }
}
