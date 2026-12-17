<?php

declare(strict_types=1);

return [
    'insufficient_leave_balance' => 'Insufficient leave balance: :available day(s) available, :requested requested.',
    'leave_overlap' => 'This period overlaps another leave request.',
    'invalid_leave_transition' => 'This request can no longer change state.',
    'cannot_approve_own_leave' => 'You cannot approve your own request.',
    'not_team_manager' => 'You can only approve requests from your team.',
    'already_checked_in' => 'You are already checked in.',
    'not_checked_in' => 'No open check-in to close.',
    'already_terminated' => 'This employee has already left the company.',
    'no_employee_profile' => 'No employee record is linked to your account.',
    'invalid_period' => 'The requested period contains no valid working day.',
    'cross_year_leave' => 'A request cannot span two years: submit one request per year.',
    'allocated_below_used' => 'Allocated balance cannot be lower than days already taken.',
    'unknown_department' => 'The selected department does not exist or is not active in the Organization module.',
];
