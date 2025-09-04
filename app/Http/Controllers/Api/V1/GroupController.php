<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ServiceException;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\GroupResources;
use App\Services\GroupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GroupController extends Controller
{
    protected $groupService;

    public function __construct(GroupService $groupService)
    {
        $this->groupService = $groupService;
    }



    public function createGroup(Request $request)
    {
        $request->validate([

            'name' => 'required|string|max:255',

        ]);

        try {
            $group = $this->groupService->createGroup($request->input('name'));
            return $this->successResponse($group, 201);
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }


    public function sendInvitation(Request $request)
    {

        $request->validate([
            'group_id' => 'required|integer|exists:groups,id',
            'name' => 'required|string',
        ]);
        try {
            $invitation = $this->groupService->sendInvitation($request->input('group_id'), $request->string('name'));
            return $this->successResponse($invitation, 201);
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function getUserInvitations()
    {
        try {
            $invitations = $this->groupService->getUserInvitations();
            return $this->successResponse($invitations);
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse(__('something_went_wrong'), 500);
        }
    }

    public function acceptInvitation($id)
    {

        $invitation = $this->groupService->acceptInvitation($id);
        return response()->json($invitation);
    }

    public function rejectInvitation($id)
    {
        $invitation = $this->groupService->rejectInvitation($id);

        return response()->json($invitation);
    }

    public function getUserGroup()
    {
        try {
            $groups = $this->groupService->getUserGroups();
            return $this->successResponse(GroupResources::collection($groups));
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function getGroupById(Request $request)
    {
        $groupId = $request->validate(['group_id' => 'required|integer'])['group_id'];
        try {

            $groups = $this->groupService->getGroupById($groupId);
            return $this->successResponse(new GroupResources($groups));
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function deleteGroup(Request $request)
    {

        $groupId = $request->validate(['group_id' => 'required|integer'])['group_id'];

        try {

            $group = $this->groupService->deleteGroup($groupId);
            return $this->successResponse([
                'status' => $group,
                'message' => __('Group deleted successfully'),
                200
            ]);
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function allGroups(){
        try {
            $files = $this->groupService->allGroups();
            return $this->successResponse(GroupResources::collection($files));
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }

 }
}
