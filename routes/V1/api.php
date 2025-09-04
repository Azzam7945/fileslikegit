<?php

use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\FileController;
use App\Http\Controllers\Api\V1\GroupController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\UserController;
use app\Services\AuthService;
use Illuminate\Support\Facades\Route;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::controller(AuthController::class)->group(function ($route) {
    $route->post('register', 'register');
    $route->post('login', 'login');
    $route->get('send-code', 'sendCode');
    $route->patch('verify', 'verifyAccount');
    $route->patch('verify-reset', 'verifyReset');
    $route->patch('reset-password', 'resetPassword');
});


Route::controller(UserController::class)->group(function ($route) {

    $route->get('users-search', 'searchUsers');



});


//secret
Route::group(['middleware' => ['auth:sanctum,secret', 'active']], function () {

    Route::controller(AuthController::class)->group(function ($route) {
        $route->post('logout', 'logout');
    });

    Route::controller(UserController::class)->group(function ($route) {

        $route->get('all-users', 'allUsers');
        $route->post('block-user', 'blockUser');
        $route->post('unblock-user', 'unblockUser');

    });

    Route::controller(GroupController::class)->group(function ($route) {
        $route->post('create-group', 'createGroup');
        $route->post('send-invitation', 'sendInvitation');
        $route->get('display-invitations', 'getUserInvitations');
        $route->post('invitations-accept/{id}', 'acceptInvitation');
        $route->post('invitations-rejrct/{id}', 'rejectInvitation');
        $route->post('show-groups', 'getUserGroup');
        $route->get('get-group', 'getGroupById');
        $route->post('delete-group', 'deleteGroup');
        $route->get('all-groups', 'allGroups');

    });

    Route::controller(NotificationController::class)->group(function ($route) {

        $route->get('get-notifications','getNotifications');
    });

    Route::controller(FileController::class)->group(function ($route) {
        $route->middleware('check.permission:view files')->group(function ($route) {
            $route->get('view-file', 'readFile');
            $route->get('file-operations', 'getFileOperations');
            $route->get('user-operations', 'getUserOperations');
            $route->get('file-backups', 'getFileBackups');

        });

        $route->middleware('check.permission:add files')->group(function ($route) {
            $route->post('upload-file', 'uploadFile');
        });

        $route->middleware('check.permission:accept file')->group(function ($route) {
            $route->get('pending-file', 'allFilePending');
            $route->post('accept-file', 'acceptFile');

        });
        $route->middleware('check.permission:edit files')->group(function ($route) {
            $route->post('update-status', 'updateFileStatus');
            $route->post('update-file', 'updateFile');
            $route->post('check-in', 'checkInFile');
            $route->post('check-out/{fileId}', 'checkOutFile');
        });

        $route->middleware('check.permission:delete files')->group(function ($route) {

            $route->post('delete-file', 'destroyFile');
        });


    $route->get('all-files', 'allFiles');

});
    });


