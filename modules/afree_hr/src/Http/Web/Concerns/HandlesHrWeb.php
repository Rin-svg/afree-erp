<?php

declare(strict_types=1);

namespace Afree\Hr\Http\Web\Concerns;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\MenuItem;
use Afree\Base\Contracts\Navigation\Navigation;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

trait HandlesHrWeb
{
    /**
     * @return array{employee_read: bool, leave_read: bool, leave_request: bool, leave_approve: bool, leave_type_manage: bool, attendance_read: bool, attendance_manage: bool}
     */
    protected function abilities(Request $request, Authorizer $authorizer): array
    {
        $user = $request->user();

        return [
            'employee_read' => $authorizer->allows($user, 'hr.employee.read'),
            'leave_read' => $authorizer->allows($user, 'hr.leave.read'),
            'leave_request' => $authorizer->allows($user, 'hr.leave.request'),
            'leave_approve' => $authorizer->allows($user, 'hr.leave.approve'),
            'leave_type_manage' => $authorizer->allows($user, 'hr.leave_type.manage'),
            'attendance_read' => $authorizer->allows($user, 'hr.attendance.read'),
            'attendance_manage' => $authorizer->allows($user, 'hr.attendance.manage'),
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

    protected function notFound(Throwable $e): never
    {
        throw new NotFoundHttpException($e->getMessage(), $e);
    }

    protected function failure(Throwable $e): RedirectResponse
    {
        return back()->withInput()->withErrors(['hr' => $e->getMessage()]);
    }

    protected function userId(Request $request): ?string
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id === null ? null : (string) $id;
    }
}
