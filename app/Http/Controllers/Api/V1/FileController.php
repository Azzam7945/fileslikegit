<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ServiceException;
use App\Helpers\logHelper;
use App\Http\Controllers\Controller;
use App\Http\Middleware\FileAspectMiddleware;
use App\Http\Middleware\PerformanceMidlleware;
use App\Http\Middleware\TransactionMiddleware;
use App\Http\Resources\V1\BackupResources;
use App\Http\Resources\V1\FileResources;
use App\Services\FileService;
use GuzzleHttp\Psr7\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


class FileController extends Controller
{
    protected $fileService;


    public function __construct(FileService $fileService)
    {
        $this->middleware(PerformanceMidlleware::class, ['only' => ['checkInFile', 'uploadFile', 'checkOutFile']]);
        $this->middleware(TransactionMiddleware::class, ['only' => ['checkInFile', 'checkOutFile', 'updateFileStatus', 'uploadFile',]]);
        $this->middleware(FileAspectMiddleware::class, ['only' => ['checkInFile']]);

        $this->fileService = $fileService;
    }


    public function readFile(Request $request)
    {

        $validatedData = $request->validate([

            'file_id' => 'required|integer'
        ]);

        try {
            $fileId = $validatedData['file_id'];

            $file = $this->fileService->readFile($fileId);

            return $this->successResponse(
                __('File retrieved successfully'),
                new FileResources($file)
            );
        } catch (ServiceException $e) {
            logHelper::logException("Service error: " . $e->getMessage(), [
                'file_id' => $validatedData['file_id'],
            ]);
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            logHelper::logException("Unexpected error: " . $e->getMessage(), [
                'file_id' => $validatedData['file_id'],
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }


    public function uploadFile(Request $request)
    {

        $validatedData = $request->validate([

            'file' => 'required|file',
            'group_id' => 'required|integer',

        ]);

        try {

            $file = $request->file('file');

            $data = $request->only('group_id');
            $fileRecord = $this->fileService->uploadFile($data, $file);

            return $this->successResponse(
                __('File uploaded successfully'),
                new FileResources($fileRecord)
            );
        } catch (ServiceException $e) {

            logHelper::logException("Service error: " . $e->getMessage(), [
                'group_id' => $validatedData['group_id'],
                'user_id' => Auth::id(),
            ]);

            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            logHelper::logException("Unexpected error: " . $e->getMessage(), [
                'group_id' => $validatedData['group_id'],
                'user_id' => Auth::id(),
            ]);

            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function updateFileStatus(Request $request)
    {

        $param = $request->validate([

            'file_id' => 'required|integer',
            'user_id' => 'nullable|integer',
            'status' => 'required|string',
        ]);

        try {

            $file = $request->input('file_id');
            $status = $request->input('status');
            $data = $request->only('user_id');
            $this->fileService->updateFileStatus($file, $status, $data['user_id'] ?? null);
            return $this->successResponse(
                __('File udated status successfully')
            );
        } catch (ServiceException $e) {
            logHelper::logException("Service error: " . $e->getMessage(), [
                'file_id' => $param['file_id'],
                'user_id' => $param['user_id'] ?? null,
                'status' => $param['status'],
            ]);
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            logHelper::logException("Unexpected error: " . $e->getMessage(), [
                'file_id' => $param['file_id'],
                'user_id' => $param['user_id'] ?? null,
                'status' => $param['status'],
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }


    public function updateFile(Request $request)
    {
        $fileId = $request->validate(['file_id' => 'required|integer'])['file_id'];

        try {
            $file = $this->fileService->updateFile($fileId);
            return $this->successResponse(
                __('File retrieved successfully'),
                new FileResources($file)
            );
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }
    public function destroyFile(Request $request)
    {

        $fileId = $request->validate(['file_id' => 'required|integer'])['file_id'];

        try {

            $file = $this->fileService->destroyFile($fileId);
            return $this->successResponse(
                __('File deleted successfully'),
            );
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (ModelNotFoundException $e) {
            return $this->errorResponse(__('File not found.'), 404);
        } catch (\Exception $e) {
            return $this->errorResponse(__('Failed to delete the file.'), 500);
        }
    }

    public function checkInFile(Request $request)
    {

        $validated = $request->validate([
            'file_ids' => 'required|array|min:1',
            'file_ids.*' => 'integer'
        ]);
        $fileIds = $validated['file_ids'];
        try {

            $files = $this->fileService->checkInFile($fileIds);

            return $this->successResponse(
                __('File checkin successfully'),

                     FileResources::collection($files['files'])

            );
        } catch (ServiceException $e) {
            logHelper::logException("Failed to check in files: ", [
                //'user_id' => $user->id,
                'file_id' => $fileIds,
                'error_message' => $e->getMessage(),
            ]);
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            logHelper::logException("Unexpected error: " . $e->getMessage(), [
                'file_id' => $param['file_id'],
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function checkOutFile(Request $request, int $fileId)
    {

        if (!$request->hasFile('file')) {
            return $this->errorResponse(
                'Please upload a file to complete the check-out process.',
                400
            );
        };

        try {

            $newFile = $request->file('file');
            $file = $this->fileService->checkOutFile($fileId, $newFile);
            return $this->successResponse(

                'File checked out successfully and updated.',
                new FileResources($file)

            );
        } catch (ServiceException $e) {
            logHelper::logException("Failed to check out file: " . $e->getMessage());

            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            logHelper::logException("Unexpected error during file check-out: " . $e->getMessage());

            return $this->errorResponse($e->getMessage(), 500);
        }
    }


    public function allFiles()
    {
        try {
            $files = $this->fileService->allFiles();
            return $this->successResponse(FileResources::collection($files));
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function allFilePending()
    {
        try {
            $files = $this->fileService->allFilePending();
            return $this->successResponse(FileResources::collection($files));
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function acceptFile(Request $request)
    {

        $validatedData = $request->validate([

            'file_id' => 'required|integer'
        ]);

        try {

            $fileId = $validatedData['file_id'];


            $files = $this->fileService->acceptFile($fileId);
            return $this->successResponse( __('File retrieved successfully'),
            new FileResources($files));
        } catch (ServiceException $e) {
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }
    public function getFileOperations(Request $request)
    {

        $fileId = $request->validate(['file_id' => 'required|integer'])['file_id'];

        try {

            $file = $this->fileService->getFileOperations($fileId);
            return $this->successResponse([
                'status' => true,
                'message' => 'File Operations returned successfully.',
                'data' => $file
            ]);
        } catch (ServiceException $e) {
            logHelper::logException("Failed to check the file: " . $e->getMessage());

            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function getUserOperations(Request $request)
    {

        $userId = $request->validate(['user_id' => 'required|integer'])['user_id'];

        try {

            $user = $this->fileService->getUserOperations($userId);
            return $this->successResponse(
                'File Operations returned successfully.',
                $user

            );
        } catch (ServiceException $e) {

            logHelper::logException("Failed to check the user: " . $e->getMessage());

            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            logHelper::logException("Failed to check the user: " . $e->getMessage());

            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function getFileBackups(Request $request)
    {

        $fileId = $request->validate(['file_id' => 'required|integer'])['file_id'];

        try {

            $files = $this->fileService->getFileBackups($fileId);

            return $this->successResponse(

                __('File backups retrieved successfully.'),
                BackupResources::collection($files)
            );
        } catch (ServiceException $e) {

            logHelper::logException("Failed to retrieve file backups: " . $e->getMessage());
            return $this->errorResponse($e->getMessage(), $e->getStatusCode());
        } catch (\Exception $e) {
            logHelper::logException("Failed to retrieve file backups: " . $e->getMessage());

            return $this->errorResponse($e->getMessage(), 500);
        }
    }
}
