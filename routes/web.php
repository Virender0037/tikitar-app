<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientLocationController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\SuperAdmin\Auth\LoginController;
use App\Http\Controllers\MeetingReportController;
use App\Http\Controllers\AdminNotificationController;




Route::get('/', function () {
    return redirect()->route('login');
});
Route::get('/login', function () {
    return view('auth.login');
})->name('login');
Route::post('/login', [App\Http\Controllers\Auth\LoginController::class, 'login'])->name('login.post');

Route::get('/meeting-report-public/{meeting}', [MeetingReportController::class, 'publicShow'])
    ->name('meetings.report.public')
    ->middleware('signed'); // verifies signature key

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [LoginController::class, 'login'])->name('login.submit');  
    Route::middleware('auth:superadmin')->group(function () {
    Route::get('/employees/data',   [EmployeeController::class, 'data'])->name('employees.data');
    Route::get('/employees/export', [EmployeeController::class, 'export'])->name('employees.export');
    Route::get('/employees/{employee}/meetings', [EmployeeController::class, 'meetings'])->name('employees.meetings');
    Route::get('/employees/{employee}/clients', [EmployeeController::class, 'clients'])->name('employees.client-meetings');
    Route::get('/employees/{employee}/teams', [EmployeeController::class, 'viewteams'])->name('employees.teams');
    Route::resource('dashboard', SuperAdminController::class);
    Route::resource('employees', EmployeeController::class);
    Route::resource('companies', CompanyController::class);
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');
});


Route::middleware(['auth'])->group(function () {
    Route::get('/dashboards', [DashboardController::class, 'index'])->name('dashboards');
    Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('logout');
	Route::get('/departments/data', [DepartmentController::class, 'data'])
		->name('departments.data');
	Route::get('/departments/export', [ DepartmentController::class, 'export'])
		->name('departments.export');
    Route::resource('departments', DepartmentController::class);
	Route::get('/categories/data',   [CategoryController::class, 'data'])->name('categories.data');
    Route::get('/categories/export', [CategoryController::class, 'export'])->name('categories.export');
    Route::resource('categories', CategoryController::class);
	Route::get('/employees/data',   [EmployeeController::class, 'data'])->name('employees.data');
	Route::get('/employees/export', [EmployeeController::class, 'export'])->name('employees.export');
    Route::resource('employees', EmployeeController::class);
    Route::get('/employees/{employee}/meetings', [EmployeeController::class, 'meetings'])->name('employees.meetings');
    Route::resource('companies', CompanyController::class);
    Route::get('/employees/{employee}/clients', [EmployeeController::class, 'clients'])->name('employees.client-meetings');
    Route::get('/employees/{employee}/teams', [EmployeeController::class, 'viewteams'])->name('employees.teams');
	Route::get('/clients/data',   [ClientController::class, 'data'])->name('clients.data');
    Route::get('/clients/export', [ClientController::class, 'export'])->name('clients.export');
    Route::resource('clients', ClientController::class);
    Route::resource('clients.locations', ClientLocationController::class);
    // Meetings Routes
	Route::get('/meetings/locations', [MeetingController::class, 'locations'])
		->name('meetings.locations');
    Route::get('/meetings', [MeetingController::class, 'index'])->name('meetings.index');
	Route::get('meetings/data', [MeetingController::class, 'data'])->name('meetings.data');
    Route::get('meetings/export', [MeetingController::class, 'export'])->name('meetings.export');
    Route::get('/meetings/{id}', [MeetingController::class, 'location'])->name('meetings.location');
    Route::get('/meetings/create', [MeetingController::class, 'create'])->name('meetings.create');
    Route::post('/meetings', [MeetingController::class, 'store'])->name('meetings.store');
    Route::get('/meetings/{meeting}', [MeetingController::class, 'show'])->name('meetings.show');
    Route::get('/meetings/{meeting}/edit', [MeetingController::class, 'edit'])->name('meetings.edit');
    Route::put('/meetings/{meeting}', [MeetingController::class, 'update'])->name('meetings.update');
    Route::delete('/meetings/{meeting}', [MeetingController::class, 'destroy'])->name('meetings.destroy');
	Route::get('/meeting-report/{meeting}', [MeetingReportController::class, 'show'])
    ->name('meetings.report.show');
	Route::get('/meeting-report-range', [MeetingReportController::class, 'range'])
    ->name('meetings.report.range');
    // Profile Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    // Notifications
    Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/data', [AdminNotificationController::class, 'data'])->name('notifications.data');
    Route::get('/notifications/create', [AdminNotificationController::class, 'create'])->name('notifications.create');
    Route::post('/notifications', [AdminNotificationController::class, 'store'])->name('notifications.store');
    Route::get('/notifications/{notification}', [AdminNotificationController::class, 'show'])->name('notifications.show');
    Route::get('/notifications/{notification}/edit', [AdminNotificationController::class, 'edit'])->name('notifications.edit');
    Route::put('/notifications/{notification}', [AdminNotificationController::class, 'update'])->name('notifications.update');
    Route::delete('/notifications/{notification}', [AdminNotificationController::class, 'destroy'])->name('notifications.destroy');    
});

