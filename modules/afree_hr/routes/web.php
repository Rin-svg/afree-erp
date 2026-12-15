<?php

declare(strict_types=1);

use Afree\Hr\Http\Web\AttendanceWebController;
use Afree\Hr\Http\Web\HrWebController;
use Afree\Hr\Http\Web\LeaveTypeWebController;
use Afree\Hr\Http\Web\LeaveWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HrWebController::class, 'index'])
    ->middleware('can:hr.employee.read')
    ->name('hr.index');

Route::get('/employees/{employee}', [HrWebController::class, 'show'])
    ->whereUuid('employee')
    ->middleware('can:hr.employee.read')
    ->name('hr.employees.show');

Route::get('/leaves', [LeaveWebController::class, 'index'])
    ->middleware('can:hr.leave.read')
    ->name('hr.leaves.index');
Route::get('/leaves/create', [LeaveWebController::class, 'create'])
    ->middleware('can:hr.leave.request')
    ->name('hr.leaves.create');
Route::post('/leaves', [LeaveWebController::class, 'store'])
    ->middleware('can:hr.leave.request')
    ->name('hr.leaves.store');
Route::post('/leaves/{leaveRequest}/approve', [LeaveWebController::class, 'approve'])
    ->whereUuid('leaveRequest')
    ->middleware('can:hr.leave.approve')
    ->name('hr.leaves.approve');
Route::post('/leaves/{leaveRequest}/reject', [LeaveWebController::class, 'reject'])
    ->whereUuid('leaveRequest')
    ->middleware('can:hr.leave.approve')
    ->name('hr.leaves.reject');
Route::post('/leaves/{leaveRequest}/cancel', [LeaveWebController::class, 'cancel'])
    ->whereUuid('leaveRequest')
    ->middleware('can:hr.leave.request')
    ->name('hr.leaves.cancel');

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
    ->whereUuid('leaveType')
    ->middleware('can:hr.leave_type.manage')
    ->name('hr.leave-types.edit');
Route::patch('/leave-types/{leaveType}', [LeaveTypeWebController::class, 'update'])
    ->whereUuid('leaveType')
    ->middleware('can:hr.leave_type.manage')
    ->name('hr.leave-types.update');

Route::get('/attendances', [AttendanceWebController::class, 'index'])
    ->middleware('can:hr.attendance.read')
    ->name('hr.attendances.index');
Route::post('/attendances', [AttendanceWebController::class, 'store'])
    ->middleware('can:hr.attendance.manage')
    ->name('hr.attendances.store');
