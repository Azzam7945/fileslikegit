<?php

namespace App\Services;

use App\Models\File;
use App\Models\User;
use App\Exceptions\ServiceException;
use Exception;
use GuzzleHttp\Psr7\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class UserService
{

    // public function index(){

    //     $user = User::all();

    //     return $user;
    // }

    public function searchUsers(string $query = null){

        $queryBuilder = User::query();

        if($query){
            $queryBuilder->where('name','like' ,"%$query%")
            ->orWhere('email','like',"%$query%");

        }
        return $queryBuilder->get();

    }



    public function allUsers() {
        if (!Auth::user()->can('all users')) {
            throw UnauthorizedException::forPermissions(['all users']);
        }

        // جلب معرف الدور admin
        $adminRoleId = Role::where('name', 'admin')->first()->id;

        // جلب المستخدمين الذين ليس لديهم دور admin
        $users = DB::table('users')
            ->leftJoin('model_has_roles', 'users.id', '=', 'model_has_roles.model_id')
            ->where(function ($query) use ($adminRoleId) {
                $query->whereNull('model_has_roles.role_id')
                      ->orWhere('model_has_roles.role_id', '!=', $adminRoleId);
            })
            ->select('users.*')
            ->get();

        return $users;
    }



        public function blockUser(int $userId)
        {
            try {


                if (Auth::id() === $userId) {
                    throw new \Exception('You cannot block yourself.');
                }

                $user = User::where('id', $userId)->firstOrFail();

                if ($user->is_active) {

                    $user->update(['is_active' => false]);
                }
            } catch (\Exception $e) {
                Log::error("Failed to block user: " . $e->getMessage());
                throw $e;
            }
        }

        public function unblockUser(int $userId)
        {


    try {
                if (Auth::id() === $userId) {
                    throw new \Exception('You cannot unblock yourself.');
                }

                $user = User::where('id', $userId)->firstOrFail();

                if (!$user->is_active) {

                    $user->update(['is_active' => true]);
                }
            } catch (\Exception $e) {
                Log::error("Failed to unblock user: " . $e->getMessage());
                throw $e;
            }
        }



}
