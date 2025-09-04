<?php

namespace App\Services;

use Exception;
use App\Models\File;
use App\Models\User;
use App\Models\Group;
use App\Models\Backup;
use App\Models\UserFile;
use App\Models\checkouts;
use App\Helpers\logHelper;
use App\Models\Notification;
use App\Traits\baseApiResponse;
use Illuminate\Support\Facades\DB;
use App\Events\CheckOutNotification;
use Illuminate\Support\Facades\Log;
use Psy\Readline\Hoa\FileException;
use App\Exceptions\ServiceException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use BilalMardini\FirebaseNotification\Facades\FirebaseNotification;


class FileService
{
    use baseApiResponse;

    /**
     * إضافة ملف جديد وتعيين حالته.
     *
     * @param array $data بيانات الملف (مثل الاسم، المجموعة، إلخ)
     * @return File
     * @throws Exception
     */

    public function readFile(int $fileId)
    {
        $file = File::findOrFail($fileId);

        if ($file->status === 'in-use') {
            throw new ServiceException("Sorry, the file is currently in use by another user.", 403);
        }

        $userGroups = Auth::user()->groups->pluck('id')->toArray();
        if (!in_array($file->group_id, $userGroups)) {
            throw new ServiceException("You are not authorized to view this file.", 403);
        }

        return $file;
    }

    public function uploadFile(array $data, $file)
    {
        // Check user permissions
        $groupId = $data['group_id'];

        $group = Group::find($groupId);
        if (!$group) {
            throw new ServiceException("Group does not exist.", 404);
        }


        // Check if user is authorized to upload to this group
        if (!Auth::user()->groups->contains('id', $groupId)) {
            throw new ServiceException("You are not authorized to upload files to this group.", 403);
        }

        DB::beginTransaction();


        $fileName = time() . '_' . str_replace(' ', '_', $file->getClientOriginalName());

        // Define directory for file storage
        $dir = 'groups/' . $groupId;

        // Ensure the directory exists
        if (!Storage::disk('public')->exists($dir)) {
            Storage::disk('public')->makeDirectory($dir, 0755, true);
        }

        // Upload the file
        $filePath = 'storage/' . $dir . '/' . $fileName;
        Storage::disk('public')->putFileAs($dir, $file, $fileName);

        $fileRecord = File::create([
            'file' => $filePath,
            'group_id' => $groupId,
            'status' => 'pending',
            'user_id' => Auth::id(), // Assign user as file owner
        ]);

        // Assign permissions to the user
        DB::table('user_file_permissions')->insert([
            'user_id' => Auth::id(),
            'file_id' => $fileRecord->id,
            'role' => 'ownerfile',
            'permissions' => json_encode(['view', 'edit', 'delete']),
        ]);

        DB::commit();

        return $fileRecord;
    }


    public function allFilePending(){


        $userGroupIds = Auth::user()->groups->pluck('id')->toArray();

        $files = File::whereIn('group_id', $userGroupIds)
            ->where('status','pending')
            ->with('group')
            ->get();

        foreach ($files as $file) {
            if (!in_array($file->group_id, $userGroupIds)) {
                throw new ServiceException("You are not authorized to view this file.");
            }
        }

        return $files;

    }

    public function acceptFile(int $fileId){

        $file = File::findOrFail($fileId);

        if($file->status === 'pending'){

            $file->update(['status' => 'free']);
            return $file;

        }
        else {
            throw new ServiceException("File is not in 'pending' status.");
        }



    }
    /**
     * تحديث حالة الملف.
     *
     * @param int $fileId رقم الملف
     * @param string $status الحالة الجديدة (مثل "free" أو "in-use")
     * @return File
     * @throws Exception
     */
    //


    public function updateFileStatus(int $fileId, string $status, ?int $userId = null): File
    {
        $currentUserId = $userId ?? Auth::id();

        $file = File::where('id', $fileId)->lockForUpdate()->first();

        if (!$file) {
            throw new ServiceException("File not found.", 404);
        }

        if ($status === 'in-use') {

            $existingReservation = UserFile::where('file_id', $fileId)->lockForUpdate()->first();


            if ($existingReservation && $existingReservation->user_id !== $currentUserId) {
                throw new ServiceException("This file is already reserved by another user.", 403);
            }

            // Create the reservation
            UserFile::updateOrCreate(
                ['file_id' => $fileId],
                ['user_id' => $currentUserId]
            );

            // Assign ownerfile role
            $user = User::findOrFail($currentUserId);
            $user->assignRole('ownerfile');

            $file->update(['status' => 'in-use']);
        } else {
            // free
            UserFile::where('file_id', $fileId)->delete();
            $file->update(['status' => 'free']);
        }

        $file->save();
        return $file;
    }


    public function updateFile(int $fileId): File
    {
        $user = Auth::user();



        $file = File::findOrFail($fileId);

        // Prevent editing if file is reserved by another user
        if ($file->status === 'in-use' && ! Auth::user()) {
            throw new \Exception(__('Cannot access; this file is already reserved by another user.'));
        }

        // Reserve the file if it's currently free
        if ($file->status === 'free') {
            $this->updateFileStatus($fileId, 'in-use', $user->id);
        }

        // Check if the user is authorized to access this file's group
        $userGroups = $user->groups->pluck('id')->toArray();
        if (!in_array($file->group_id, $userGroups)) {
            throw new \Exception("You are not authorized to view this file.");
        }

        return $file;
    }


    public function destroyFile(int $fileId): bool
    {
        $file = File::findOrFail($fileId);


        // Ensure the file is not reserved or in-use
        if ($file->status === 'in-use') {
            throw new ServiceException("Cannot delete the file because it is currently in use by another user.");
        }
        $groupId = $file->group_id;

        // Check if the user has permission to delete the file (owner or admin)
        if (
            $file->user_id !== Auth::id() &&
            !Auth::user()->hasRole('ownerfile') &&
            (
                !Auth::user()->hasRole('ownergroup') ||
                !Auth::user()->groups->contains('id', $groupId)
            )
        ) {
            throw new ServiceException("You do not have permission to delete this file.");
        }
        // delete user file permissions
        DB::table('user_file_permissions')->where('file_id', $fileId)->delete();

        // delete the file from storage
        if (Storage::disk('public')->exists($file->file)) {
            Storage::disk('public')->delete($file->file);
        }

        // delete the file record from the database
        $file->delete();

        return true;
    }



    public function checkInFile(array $fileIds)
    {


        $user = Auth::user();

        // $file = File::findOrFail($fileId);


        $files = File::whereIn('id', $fileIds)->with('group')->lockForUpdate()->get();

        if (!$files || $files->isEmpty()) {
            throw new ServiceException(__('No files found for the given IDs'), 404);

            // throw new \Exception("No valid files found for the given IDs.");
        }

        foreach ($files as $file) {
            if ($file->status !== 'free') {
                throw new ServiceException("The file'{$file->file}' is not free and cannot be checked in.");
            }
        }


        $checkIns = [];
        foreach ($files as $file) {
            $this->createBackup($file, 'check-in');
            $this->updateFileStatus($file->id, 'in-use', $user->id);


            $checkIns[] = [
                'file_id' => $file->id,
                'user_id' => $user->id,
                'type' => 'in-check',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $file->user_id = $user->id;
            $receivers = $file->group->users;
            $originalFileName = pathinfo($file->file, PATHINFO_FILENAME);
            $title = 'Some files have been reserved.';
            $body = "A file:'{$originalFileName}' in your group has been reserved.!";
            $groupId = $file->group_id;
            event(new CheckOutNotification($groupId, $title, $body, $receivers));

        }

        DB::table('checkouts')->insert($checkIns);


        return [

           'files'=> $files,
            'user_id'=> $user->id
        ];
    }

    public function checkOutFile(int $fileId, $newFile = null)
    {
        $user = Auth::user();
        $file = File::findOrFail($fileId);
        // use wherehas
        $reservation = UserFile::where('file_id', $fileId)->first();
        if (!$reservation || $reservation->user_id !== $user->id) {

            throw new ServiceException("You do not have permission to check out this file.");
        }

        if ($newFile) {
            $originalFileName = pathinfo($file->file, PATHINFO_FILENAME);
            $originalFileExtension = pathinfo($file->file, PATHINFO_EXTENSION);

            $newFileExtension = $newFile->getClientOriginalExtension();
            if ($newFileExtension !== $originalFileExtension) {

                throw new ServiceException("The uploaded file must have the same extension as the original file ({$originalFileExtension}).");
            }

            $newFileName = $originalFileName . '.' . $originalFileExtension;
            $dir = 'groups/' . $file->group_id;

            // $this->createBackup($file, 'check-out');
            if (Storage::disk('public')->exists($file->file)) {
                Storage::disk('public')->delete($file->file);
            }

            $filePath = 'storage/' . $dir . '/' . $newFileName;
            Storage::disk('public')->putFileAs($dir, $newFile, $newFileName);
            $file->file = $filePath;
        }

        $this->updateFileStatus($fileId, 'free');

        DB::table('checkouts')->insert([
            'file_id' => $fileId,
            'user_id' => $user->id,
            'type' => 'out-check',
            'created_at' => now(),
            'updated_at' => now(),

        ]);
        $receivers = $file->group->users;
        $originalFileName = pathinfo($file->file, PATHINFO_FILENAME);

        $title = 'Some files have been edited.';
        $body = "A file:'{$originalFileName}' in your group has been edited.!";
        $groupId = $file->group_id;
        event(new CheckOutNotification($groupId,$title,$body,$receivers));
        // $result = FirebaseNotification::setTitle('Some files have been edited.')
        //     ->setBody("A file:'{$originalFileName}' in your group has been edited.!")
        //     ->setUsers($receivers)  // Target specific users
        //     ->push();

        return $file;
    }

    protected function createBackup(File $file, string $actionType)
    {
        try {
            // Define backup directory path
            $backupDir = storage_path('app/public/backups/' . $file->group_id);

            // Ensure backup directory exists
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0755, true);
            }

            // Define file paths
            $filePath = str_replace('storage/', '', $file->file); // إزالة 'storage/' إذا كانت موجودة
            $sourcePath = storage_path('app/public/' . ltrim($filePath, '/'));
            if (!file_exists($sourcePath)) {
                Log::error("Source file does not exist: " . $sourcePath);
                throw new ServiceException("Original file not found.");
            }

            $originalFileName = pathinfo($file->file, PATHINFO_FILENAME);
            $originalFileExtension = pathinfo($file->file, PATHINFO_EXTENSION);

            // Count existing backups for versioning
            $existingBackups = DB::table('backups')
                ->where('file_id', $file->id)
                ->where('file_name', 'LIKE', "{$originalFileName}_%")
                ->count();

            // Generate backup file name
            $backupFileName = "{$originalFileName}_" . now()->format('Ymd_His') . "_v" . ($existingBackups + 1) . ".{$originalFileExtension}";
            $backupPath = $backupDir . '/' . $backupFileName;

            // Copy file to backup location
            if (!copy($sourcePath, $backupPath)) {
                Log::error("Failed to copy file to: " . $backupPath);
                throw new ServiceException("Failed to create backup.");
            }

            Log::info("Backup successfully created at: " . $backupPath);

            // Store backup metadata in database
            DB::table('backups')->insert([
                'file_id' => $file->id,
                'file_path' => 'storage/backups/' . $file->group_id . '/' . $backupFileName,
                'file_name' => $backupFileName,
                'user_id' => Auth::id(),
                'action_type' => $actionType,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (ServiceException $e) {
            // Log and rethrow ServiceException
            Log::error("Service exception in createBackup: " . $e->getMessage());
            throw $e;
        } catch (\Exception $e) {
            // Log and handle other exceptions
            Log::error("Failed to create backup: " . $e->getMessage());
            throw new \Exception("Backup creation failed: " . $e->getMessage());
        }
    }



    public function getFileBackups(int $fileId)
    {

        $file = File::findOrFail($fileId);
        $userGroup = Auth::user()->groups->pluck('id')->toArray();
        if (!in_array($file->group_id, $userGroup)) {
            throw new ServiceException("You are not authorized to view backups for this file.");
        }

        $backups = Backup::where('file_id', $fileId)
            ->orderBy('created_at', 'desc')
            ->get();

        return $backups;
    }

    public function getFileOperations(int $fileId)
    {
        $file = File::findOrFail($fileId);
        $userGroup = Auth::user()->groups->pluck('id')->toArray();
        if (!in_array($file->group_id, $userGroup)) {

            throw new ServiceException("You are not authorized to view this file.");
        } else {
            return DB::table('checkouts')
                ->where('file_id', $fileId)
                ->orderBy('created_at', 'desc')
                ->get();
        }
    }


    public function getUserOperations(int $userId)
    {

        $admin = Auth::user();
        if (!$admin->hasRole('ownerfile')) {

            throw new ServiceException("You do not have permission to show 'user operations'.");
        }

        $user = User::where('id', $userId)->first();

        if (!$user) {

            throw new ServiceException("User with username '{$userId}' not found.");
        }

        $operation = checkouts::where('user_id', $userId)
            ->whereHas('file', function ($query) use ($admin) {
                $groupIds = $admin->groups->pluck('id')->toArray();
                $query->whereIn('group_id', $groupIds);
            })->get();

        return $operation;
    }



    public function allFiles()
    {
        $user = Auth::user();

        if (!$user->can('all files')) {
            throw UnauthorizedException::forPermissions(['edit files']);
        }
        $files = File::getAllFiles();

        return $files;
    }
}
