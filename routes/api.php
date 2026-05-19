<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MeetingController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\UserLocationController;
use App\Http\Controllers\Api\VersionController;
use App\Http\Controllers\Api\FcmTokenController;
use App\Http\Controllers\Api\FcmNotificationController;
use App\Http\Controllers\Api\AdminNotificationController;
use App\Http\Controllers\Api\TodolistController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::post('/login', [AuthController::class, 'login']);
Route::get('/app/version', [VersionController::class, 'show']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // User routes
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::patch('/profile', [ProfileController::class, 'update']);
	Route::put('/fcm-token', [FcmTokenController::class, 'updateToken']);
	Route::post('/send-notification', [FcmNotificationController::class, 'sendNotification']);

    // Department routes
    Route::get('/departments', [DepartmentController::class, 'index']);
    Route::get('/departments/{department}', [DepartmentController::class, 'show']);

    // Employee routes
    Route::get('/reporting-employees', [EmployeeController::class, 'reportingEmployees']);
    Route::get('/employees/reporting-all', [EmployeeController::class, 'allReportingEmployees']);
    Route::get('/specific-employees/{id}', [EmployeeController::class, 'SpecificReportingEmployees']);
    Route::get('/my-manager', [EmployeeController::class, 'myManager']);




    // Category routes
    Route::prefix('categories')->group(function () {
        Route::get('/', [CategoryController::class, 'index']);
        Route::get('/{category}', [CategoryController::class, 'show']);
    });

    //Company routes
    Route::post('/companies', [CompanyController::class, 'store']);
    Route::get('/companies', [CompanyController::class, 'index']);
    Route::get('companies/{company}/users', [CompanyController::class, 'users']);

    //Todolist routes
    Route::get('/todolist', [TodolistController::class, 'index']);
    Route::post('/todolist', [TodolistController::class, 'store']);
    Route::delete('/todolist/{id}', [TodolistController::class, 'destroy']);
    Route::put('/todolist/{id}', [TodolistController::class, 'update']);

    // Meeting routes
    Route::prefix('meetings')->group(function () {
        Route::post('/', [MeetingController::class, 'store']);
        Route::get('/user', [MeetingController::class, 'userMeetings']);
        Route::get('/{meeting}/visiting-card', [MeetingController::class, 'downloadVisitingCard']);
        Route::get('/user/{id}', [MeetingController::class, 'getUserMeetings']);
        Route::get('/currentmonthmeetings', [MeetingController::class, 'currentmonthmeetings']);
        Route::get('/mypersonaltarget', [MeetingController::class, 'mypersonaltarget']);
        Route::get('/bonusmetric', [MeetingController::class, 'bonusmetric']);
        Route::get('/currentmonthtarget', [MeetingController::class, 'currentmonthtarget']);
    });

    // Client routes
    Route::prefix('clients')->group(function () {
        Route::get('/', [ClientController::class, 'index']);
        Route::get('/getcompanies/{id}', [ClientController::class, 'getcompanies']);
        Route::get('/getcontactperson/{clientid}/{userid}', [ClientController::class, 'getcontactperson']);
        Route::get('/getcontactpersononuserid/{userid}', [ClientController::class, 'getcontactpersononuserid']);
        Route::post('/saveContactPerson', [ClientController::class, 'store']);
        Route::post('/savethecompany', [ClientController::class, 'savecompany']);
        Route::post('/contactpersonsave', [ClientController::class, 'contactpersonsave']);
        Route::post('/saveCompany', [ClientController::class, 'storeclients']);
		Route::put('/editCompany/{id}', [ClientController::class, 'editclients']);
		Route::get('/getclientid/{id}', [ClientController::class, 'getClientById']);
        Route::get('/{client}', [ClientController::class, 'show']);
        Route::put('/{client}', [ClientController::class, 'update']);
        //Route::delete('/{client}', [ClientController::class, 'destroy']);
    });

    //Change password
    Route::post('/admin/notifications', [AdminNotificationController::class, 'store']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::get('/user/clients', [ClientController::class, 'userClients']);
	Route::apiResource('user-locations', UserLocationController::class);
	Route::get('/user-locations/{user_id}', [UserLocationController::class, 'getByUser']);
	Route::delete('/user-locations/{user_id}', [UserLocationController::class, 'destroyByUser']);
    Route::put('/app/version', [VersionController::class, 'update']);
}); 
Route::get('/states', function () {
    return response()->json(json_decode(file_get_contents(storage_path('app/data/states.json'))));
});



 