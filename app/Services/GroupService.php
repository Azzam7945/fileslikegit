<?php

namespace App\Services;

use App\Models\File;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Exception;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Exceptions\UnauthorizedException;

class GroupService
{
    /**
     * إنشاء مجموعة جديدة.
     *
     * @param string $name اسم المجموعة
     * @return Group
     * @throws Exception
     */

    public function createGroup($name): Group
    {
        if (Group::where('name', $name)->exists()) {
            throw new \Exception("A group with this name already exists.");
        }


        $group = Group::create([
            'name' => $name,
            'owner_id' => Auth::id(),
        ]);

        $owner = Auth::user();
        $owner->assignRole('ownergroup');

        // Add the owner as a member of the group
        $group->users()->attach($owner->id);

        return $group;
    }

    public function sendInvitation(int $groupId, string $username): Invitation
    {

        $user = User::where('name', $username)->first();

        if (!$user) {

            throw new \Exception("User with username '{$username}' not found.");
        }




        return Invitation::create([

            'group_id' => $groupId,
            'inviter_id' => Auth::id(),
            'invitee_id' => $user->id,
            'status' => 'pending',

        ]);
    }


    public function getUserInvitations()
    {

        $invits = Invitation::where('invitee_id', Auth::id())
            ->where('status', 'pending')
            ->with('group')
            ->get();

        return $invits;
    }

    public function acceptInvitation(int $invitationId)
    {

        $invitation = Invitation::where('id', $invitationId)
            ->where('invitee_id', Auth::id())->firstOrFail();

        $invitation->status = 'accepted';
        $invitation->save();
        $invitation->group->users()->attach($invitation->invitee_id);

        $invitee = Auth::user();
        $invitee->assignRole('member2');

        return $invitation;
    }

    public function rejectInvitation(int $invitationId)
    {

        $invitation = Invitation::where('id', $invitationId)
            ->where('invitee_id', Auth::id())->firstOrFail();

        $invitation->status = 'rejected';
        $invitation->save();
        return $invitation;
    }


    public function getUserGroups()
    {
        $user = Auth::user();
        $groups = Group::where('owner_id', $user->id)
            ->orWhereHas('users', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->get();

        return $groups;
    }

    public function getGroupById(int $groupId): Group
    {
        return Group::with(['users', 'files' => function ($query) {
            $query->where('status', '!=', 'pending');}])
        ->findOrFail($groupId);

    }

    public function deleteGroup(int $groupId) {
        try {
            $group = Group::findOrFail($groupId);
            DB::beginTransaction();
            // Check if the user has permission to delete files
            if (!Auth::user()->can('delete group')) {
                throw UnauthorizedException::forPermissions(['delete group']);
            }

            DB::table('user_groups')->where('group_id', $group)->delete();
            DB::table('invitations')->where('group_id', $group)->delete();
           $files = DB::table('files')->where('group_id', $group)->get();
           foreach ($files as $file){
            // $file->userFilePermissions()->delete();

            // $file->users()->detach();

            DB::table('user_file_permissions')->where('file_id', $file->id)->delete();
            DB::table('user_files')->where('file_id', $file->id)->delete();

            if (Storage::disk('public')->exists($file->file)) {
                Storage::disk('public')->delete($file->file);
            }

            $file->delete();
        }
        $group->delete();
        DB::commit();

        }
        catch (Exception $e) {
            DB::rollBack();
            Log::error("Group deletion failed: " . $e->getMessage());
            throw new Exception("Failed to delete the Group: " . $e->getMessage());
        }
    }

    public function allGroups(){

        $groups = Group::getAllGroups();

        return $groups;
    }

}
