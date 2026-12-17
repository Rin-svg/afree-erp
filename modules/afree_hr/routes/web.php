<?php

declare(strict_types=1);

use Afree\Hr\Http\Web\AttendanceWebController;
use Afree\Hr\Http\Web\EmployeeWebController;
use Afree\Hr\Http\Web\HrWebController;
use Afree\Hr\Http\Web\LeaveRequestWebController;
use Afree\Hr\Http\Web\LeaveTypeWebController;
use Illuminate\Support\Facades\Route;

$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

// Employés
Route::get('/', [HrWebController::class, 'index'])
    ->middleware('can:hr.employee.read')
    ->name('hr.index');

Route::get('/employees/create', [EmployeeWebController::class, 'create'])
    ->middleware('can:hr.employee.create')
    ->name('hr.employees.create');
Route::post('/employees', [EmployeeWebController::class, 'store'])
    ->middleware('can:hr.employee.create')
    ->name('hr.employees.store');

Route::get('/employees/{employee}', [HrWebController::class, 'show'])
    ->where('employee', $uuid)
    ->middleware('can:hr.employee.read')
    ->name('hr.employees.show');
Route::get('/employees/{employee}/edit', [EmployeeWebController::class, 'edit'])
    ->where('employee', $uuid)
    ->middleware(['can:hr.employee.read', 'can:hr.employee.update'])
    ->name('hr.employees.edit');
Route::patch('/employees/{employee}', [EmployeeWebController::class, 'update'])
    ->where('employee', $uuid)
    ->middleware('can:hr.employee.update')
    ->name('hr.employees.update');
Route::post('/employees/{employee}/terminate', [EmployeeWebController::class, 'terminate'])
    ->where('employee', $uuid)
    ->middleware('can:hr.employee.terminate')
    ->name('hr.employees.terminate');
Route::post('/employees/{employee}/children', [EmployeeWebController::class, 'storeChild'])
    ->where('employee', $uuid)
    ->middleware('can:hr.employee.update')
    ->name('hr.employees.children.store');
Route::delete('/employees/{employee}/children/{child}', [EmployeeWebController::class, 'destroyChild'])
    ->where(['employee' => $uuid, 'child' => $uuid])
    ->middleware('can:hr.employee.update')
    ->name('hr.employees.children.destroy');

// Types de congé
Route::get('/leave-types', [LeaveTypeWebController::class, 'index'])
    ->middleware('can:hr.leave.read')
    ->name('hr.leave-types.index');
Route::get('/leave-types/create', [LeaveTypeWebController::class, 'create'])
    ->middleware('can:hr.leave_type.manage')
    ->name('hr.leave-types.create');
Route::post('/leave-types', [LeaveTypeWebController::class, 'store'])
    ->middleware('can:hr.leave_type.manage')
    ->name('hr.leave-types.store');
Route::get('/leave-types/{leaveType}/edit', [LeaveTypeWebController::class, 'edit'])
    ->where('leaveType', $uuid)
    ->middleware(['can:hr.leave.read', 'can:hr.leave_type.manage'])
    ->name('hr.leave-types.edit');
Route::patch('/leave-types/{leaveType}', [LeaveTypeWebController::class, 'update'])
    ->where('leaveType', $uuid)
    ->middleware('can:hr.leave_type.manage')
    ->name('hr.leave-types.update');

// Demandes de congé
Route::get('/leave-requests', [LeaveRequestWebController::class, 'index'])
    ->middleware('can:hr.leave.read')
    ->name('hr.leave-requests.index');
Route::get('/leave-requests/create', [LeaveRequestWebController::class, 'create'])
    ->middleware('can:hr.leave.request')
    ->name('hr.leave-requests.create');
Route::post('/leave-requests', [LeaveRequestWebController::class, 'store'])
    ->middleware('can:hr.leave.request')
    ->name('hr.leave-requests.store');
Route::post('/leave-requests/{leaveRequest}/approve', [LeaveRequestWebController::class, 'approve'])
    ->where('leaveRequest', $uuid)
    ->middleware('can:hr.leave.approve')
    ->name('hr.leave-requests.approve');
Route::post('/leave-requests/{leaveRequest}/reject', [LeaveRequestWebController::class, 'reject'])
    ->where('leaveRequest', $uuid)
    ->middleware('can:hr.leave.approve')
    ->name('hr.leave-requests.reject');
Route::post('/leave-requests/{leaveRequest}/cancel', [LeaveRequestWebController::class, 'cancel'])
    ->where('leaveRequest', $uuid)
    ->middleware('can:hr.leave.request')
    ->name('hr.leave-requests.cancel');

// Présences
Route::get('/attendances', [AttendanceWebController::class, 'index'])
    ->middleware('can:hr.attendance.read')
    ->name('hr.attendances.index');
Route::post('/attendances', [AttendanceWebController::class, 'store'])
    ->middleware('can:hr.attendance.manage')
    ->name('hr.attendances.store');
