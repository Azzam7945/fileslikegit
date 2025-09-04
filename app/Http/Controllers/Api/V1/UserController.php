<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ServiceException;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\FileResources;
use App\Http\Resources\V1\UserResource;
use Illuminate\Http\Request;
use App\Services\UserService;


class UserController extends Controller
{
    protected $userService;
    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function searchUsers(Request $request)
    {
        // $request->validate([
        //     'query' => 'required|string',
        // ]);

        $query = $request->input('query', null); // قيمة البحث، وإذا لم تُحدد تكون null
        try {

            $users = $this->userService->searchUsers($query);

            return $this->successResponse($users, 201);
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse(__('something_went_wrong'), 500);
        }
    }


    public function allUsers(){
        try {
            $users = $this->userService->allUsers();
            return $this->successResponse(UserResource::collection($users));
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }

 }


 public function blockUser(Request $request){

   
    

        $userId = $request->validate(['user_id' => 'required|integer'])['user_id'];

        try {

            $user = $this->userService->blockUser($userId);
            return $this->successResponse([
                'status' => $user,
                'message' => ('User blocked successfully'),
                200
            ]);
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function unblockUser(Request $request){
        $userId = $request->validate(['user_id' => 'required|integer'])['user_id'];

        try {

            $user = $this->userService->unblockUser($userId);
            return $this->successResponse([
                'status' => $user,
                'message' => ('User unblocked successfully'),
                200
            ]);
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }




}
