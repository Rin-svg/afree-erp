<?php

declare(strict_types=1);

use Afree\Hr\Http\AttendanceController;
use Afree\Hr\Http\EmployeeChildController;
use Afree\Hr\Http\EmployeeController;
use Afree\Hr\Http\LeaveRequestController;
use Afree\Hr\Http\LeaveTypeController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): array => [
    'data' => [
        'module' => 'afree_hr',
        'status' => 'active',
    ],
]);

$uuid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::middleware(['auth:sanctum', 'afree.active', 'afree.mfa'])
    ->where(['employee' => $uuid, 'child' => $uuid, 'leaveType' => $uuid, 'leaveRequest' => $uuid])
    ->group(static function (): void {
        // Employés
        Route::get('/employees', [EmployeeController::class, 'index'])->middleware('can:hr.employee.read');
        Route::post('/employees', [EmployeeController::class, 'store'])->middleware('can:hr.employee.create');
        Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->middleware('can:hr.employee.read');
        Route::patch('/employees/{employee}', [EmployeeController::class, 'update'])->middleware('can:hr.employee.update');
        Route::post('/employees/{employee}/terminate', [EmployeeController::class, 'terminate'])->middleware('can:hr.employee.terminate');

        // Enfants du dossier employé
        Route::get('/employees/{employee}/children', [EmployeeChildController::class, 'index'])->middleware('can:hr.employee.read');
        Route::post('/employees/{employee}/children', [EmployeeChildController::class, 'store'])->middleware('can:hr.employee.update');
        Route::patch('/employees/{employee}/children/{child}', [EmployeeChildController::class, 'update'])->middleware('can:hr.employee.update');
        Route::delete('/employees/{employee}/children/{child}', [EmployeeChildController::class, 'destroy'])->middleware('can:hr.employee.update');

        Route::get('/employees/{employee}/leave-balances', [LeaveRequestController::class, 'balances'])->middleware('can:hr.leave.read');
        Route::get('/employees/{employee}/attendance-summary', [AttendanceController::class, 'summary'])->middleware('can:hr.attendance.read');

        // Types de congé
        Route::get('/leave-types', [LeaveTypeController::class, 'index'])->middleware('can:hr.leave.read');
        Route::post('/leave-types', [LeaveTypeController::class, 'store'])->middleware('can:hr.leave_type.manage');
        Route::patch('/leave-types/{leaveType}', [LeaveTypeController::class, 'update'])->middleware('can:hr.leave_type.manage');

        // Demandes de congé
        Route::get('/leave-requests', [LeaveRequestController::class, 'index'])->middleware('can:hr.leave.read');
        Route::post('/leave-requests', [LeaveRequestController::class, 'store'])->middleware('can:hr.leave.request');
        Route::get('/leave-requests/{leaveRequest}', [LeaveRequestController::class, 'show'])->middleware('can:hr.leave.read');
        Route::post('/leave-requests/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])->middleware('can:hr.leave.approve');
        Route::post('/leave-requests/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])->middleware('can:hr.leave.approve');
        Route::post('/leave-requests/{leaveRequest}/cancel', [LeaveRequestController::class, 'cancel'])->middleware('can:hr.leave.request');

        // Présences
        Route::get('/attendances', [AttendanceController::class, 'index'])->middleware('can:hr.attendance.read');
        Route::post('/attendances', [AttendanceController::class, 'store'])->middleware('can:hr.attendance.manage');
    });
