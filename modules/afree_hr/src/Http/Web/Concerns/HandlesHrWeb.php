<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Web\Concerns;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\MenuItem;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Hr\Domain\AttendanceInvalid;
use Afree\Hr\Domain\EmployeeChildNotFound;
use Afree\Hr\Domain\EmployeeInvalid;
use Afree\Hr\Domain\EmployeeNotFound;
use Afree\Hr\Domain\EmployeeTerminated;
use Afree\Hr\Domain\LeaveConflict;
use Afree\Hr\Domain\LeaveRequestInvalid;
use Afree\Hr\Domain\LeaveRequestNotFound;
use Afree\Hr\Domain\LeaveTypeInvalid;
use Afree\Hr\Domain\LeaveTypeNotFound;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Outils communs aux écrans web du module : navigation, permissions de
 * l'utilisateur et traduction des erreurs métier en erreurs de formulaire.
 */
trait HandlesHrWeb
{
    /**
     * @return array{employee_read: bool, employee_create: bool, employee_update: bool, employee_terminate: bool, leave_read: bool, leave_request: bool, leave_approve: bool, leave_type_manage: bool, attendance_read: bool, attendance_manage: bool, account_manage: bool}
     */
    protected function abilities(Request $request, Authorizer $authorizer): array
    {
        $user = $request->user();

        return [
            'employee_read' => $authorizer->allows($user, 'hr.employee.read'),
            'employee_create' => $authorizer->allows($user, 'hr.employee.create'),
            'employee_update' => $authorizer->allows($user, 'hr.employee.update'),
            'employee_terminate' => $authorizer->allows($user, 'hr.employee.terminate'),
            'leave_read' => $authorizer->allows($user, 'hr.leave.read'),
            'leave_request' => $authorizer->allows($user, 'hr.leave.request'),
            'leave_approve' => $authorizer->allows($user, 'hr.leave.approve'),
            'leave_type_manage' => $authorizer->allows($user, 'hr.leave_type.manage'),
            'attendance_read' => $authorizer->allows($user, 'hr.attendance.read'),
            'attendance_manage' => $authorizer->allows($user, 'hr.attendance.manage'),
            'account_manage' => $authorizer->allows($user, 'org.account.manage'),
        ];
    }

    /**
     * @return list<MenuItem>
     */
    protected function navigation(Request $request, Navigation $navigation): array
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException;
        }

        /** @var list<MenuItem> $items */
        $items = $navigation->for($user);

        return $items;
    }

    /**
     * Une référence inconnue donne 404. Une règle de gestion refusée est
     * renvoyée au formulaire comme une erreur de saisie (clé « hr »).
     *
     * @template T
     *
     * @param  callable(): T  $action
     * @return T
     */
    protected function mapErrors(callable $action): mixed
    {
        try {
            return $action();
        } catch (EmployeeNotFound|EmployeeChildNotFound|LeaveTypeNotFound|LeaveRequestNotFound $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        } catch (EmployeeTerminated|EmployeeInvalid|LeaveTypeInvalid|LeaveRequestInvalid|LeaveConflict|AttendanceInvalid $e) {
            throw ValidationException::withMessages(['hr' => $e->getMessage()]);
        }
    }

    protected function userId(Request $request): ?string
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id === null ? null : (string) $id;
    }
}
